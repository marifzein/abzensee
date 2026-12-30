<?php

namespace App\Http\Controllers;

use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\PromotionBatch;
use App\Models\PromotionItem;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentPromotionController extends Controller
{
    private function isManager(?User $user): bool
    {
        return (bool) ($user?->isSuperAdmin() || $user?->isAdmin());
    }

    public function index(Request $request): View|Response
    {
        $user = $request->user();
        $isAdmin = $this->isManager($user);
        $isSuperAdmin = (bool) $user?->isSuperAdmin();
        $setting = SchoolSetting::current();
        $grades = $setting->level->grades();

        $requestedMode = $request->string('mode')->toString();
        $mode = $isAdmin && in_array($requestedMode, ['auto_grade', 'random_cohort', 'manual_pull'], true)
            ? $requestedMode
            : 'manual_pull';

        $allActiveClassrooms = Classroom::query()
            ->where('is_active', true)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $allowedTargetClassrooms = $isAdmin
            ? $allActiveClassrooms
            : $user->classrooms()->where('is_active', true)->orderBy('grade_level')->orderBy('name')->get();

        // AJAX paging fragmen item per batch untuk modal
        $itemsOnlyBatchId = $request->integer('batch_id');
        if ($request->boolean('items_only') && $itemsOnlyBatchId > 0) {
            $batch = PromotionBatch::query()
                ->with('targetClassroom')
                ->when(! $isAdmin, function ($q) use ($allowedTargetClassrooms) {
                    $q->where('mode', 'manual_pull')
                        ->whereIn('target_classroom_id', $allowedTargetClassrooms->pluck('id'));
                })
                ->findOrFail($itemsOnlyBatchId);

            $items = PromotionItem::query()
                ->with(['student', 'fromClassroom', 'toClassroom'])
                ->where('promotion_batch_id', $batch->id)
                ->orderBy('id')
                ->paginate(25, ['*'], 'items_page')
                ->withQueryString();

            return response()->view('promotions._batch_items_modal', [
                'batch' => $batch,
                'items' => $items,
            ]);
        }

        $tracks = $allActiveClassrooms
            ->pluck('track')
            ->filter(static fn ($t) => $t !== null && $t !== '')
            ->unique()
            ->values();

        // Students already queued in any draft batch (prevent double pull across drafts)
        $lockedStudentIds = PromotionItem::query()
            ->whereHas('batch', fn ($q) => $q->where('status', 'draft'))
            ->pluck('student_id')
            ->all();

        // Mode 2 preview state
        $randomPreview = collect();
        $sourceGrade = $request->integer('source_grade') ?: $setting->level->minGrade();
        $selectedTrack = $request->string('track')->toString();

        if ($isAdmin && $mode === 'random_cohort' && $request->boolean('preview')) {
            $randomPreview = $this->buildRandomPreview($sourceGrade, $selectedTrack, $setting->use_track, $lockedStudentIds);
        }

        // Mode 3 target classroom & search
        $targetClassroomId = $request->integer('target_classroom_id');
        $targetClassroom = $allowedTargetClassrooms->firstWhere('id', $targetClassroomId)
            ?? $allowedTargetClassrooms->first();

        $search = trim($request->string('q')->toString());
        $fromClassroomId = $request->integer('from_classroom_id');
        $candidateStudents = collect();

        if ($mode === 'manual_pull' && $targetClassroom) {
            $candidateStudents = Student::query()
                ->with('classroom')
                ->where('status', StudentStatus::Active->value)
                ->where('is_active', true)
                ->where('classroom_id', '!=', $targetClassroom->id)
                ->when($lockedStudentIds !== [], fn ($q) => $q->whereNotIn('id', $lockedStudentIds))
                ->when($fromClassroomId > 0, fn ($q) => $q->where('classroom_id', $fromClassroomId))
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('nisn', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate(15, ['*'], 'manual_page')
                ->withQueryString();
        }

        // Batches list (tanpa eager load items agar ringan)
        $batches = PromotionBatch::query()
            ->with(['targetClassroom', 'creator', 'finalizer'])
            ->withCount('items')
            ->when(! $isAdmin, function ($q) use ($allowedTargetClassrooms) {
                $q->where('mode', 'manual_pull')
                    ->whereIn('target_classroom_id', $allowedTargetClassrooms->pluck('id'));
            })
            ->latest('id')
            ->limit(5)
            ->get();

        // Check if finalized batches have new attendance records after finalized_at
        $postFinalizeAttendanceCounts = [];
        foreach ($batches as $batch) {
            if ($batch->status === 'finalized' && $batch->finalized_at) {
                $studentIds = PromotionItem::query()
                    ->where('promotion_batch_id', $batch->id)
                    ->pluck('student_id');

                $postFinalizeAttendanceCounts[$batch->id] = $studentIds->isEmpty()
                    ? 0
                    : Attendance::query()
                        ->whereIn('student_id', $studentIds)
                        ->whereDate('attendance_date', '>=', $batch->finalized_at->toDateString())
                        ->count();
            }
        }

        return view('promotions.index', [
            'isAdmin' => $isAdmin,
            'isSuperAdmin' => $isSuperAdmin,
            'setting' => $setting,
            'grades' => $grades,
            'mode' => $mode,
            'allActiveClassrooms' => $allActiveClassrooms,
            'allowedTargetClassrooms' => $allowedTargetClassrooms,
            'tracks' => $tracks,
            'sourceGrade' => $sourceGrade,
            'selectedTrack' => $selectedTrack,
            'randomPreview' => $randomPreview,
            'targetClassroom' => $targetClassroom,
            'fromClassroomId' => $fromClassroomId,
            'search' => $search,
            'candidateStudents' => $candidateStudents,
            'batches' => $batches,
            'postFinalizeAttendanceCounts' => $postFinalizeAttendanceCounts,
        ]);
    }

    public function storeAutoGrade(Request $request): RedirectResponse
    {
        abort_unless($this->isManager($request->user()), 403);

        $setting = SchoolSetting::current();
        $grades = $setting->level->grades();
        rsort($grades);
        $maxGrade = max($grades);

        $classroomsByGrade = Classroom::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->groupBy('grade_level');

        $lockedStudentIds = PromotionItem::query()
            ->whereHas('batch', fn ($q) => $q->where('status', 'draft'))
            ->pluck('student_id')
            ->all();

        $plan = [];
        foreach ($grades as $grade) {
            /** @var Collection<int, Classroom> $sourceClassrooms */
            $sourceClassrooms = $classroomsByGrade->get($grade, collect());
            /** @var Collection<int, Classroom> $targetClassrooms */
            $targetClassrooms = $grade < $maxGrade
                ? $classroomsByGrade->get($grade + 1, collect())
                : collect();

            foreach ($sourceClassrooms as $sourceClass) {
                $students = Student::query()
                    ->where('classroom_id', $sourceClass->id)
                    ->where('status', StudentStatus::Active->value)
                    ->where('is_active', true)
                    ->when($lockedStudentIds !== [], fn ($q) => $q->whereNotIn('id', $lockedStudentIds))
                    ->get();

                if ($students->isEmpty()) {
                    continue;
                }

                if ($grade === $maxGrade) {
                    foreach ($students as $student) {
                        $plan[] = [
                            'student_id' => $student->id,
                            'from_classroom_id' => $sourceClass->id,
                            'to_classroom_id' => null,
                            'from_status' => $student->status->value,
                            'to_status' => StudentStatus::Graduated->value,
                        ];
                    }
                    continue;
                }

                $targetClass = $this->matchNextGradeClassroom($sourceClass, $targetClassrooms, $grade);
                if (! $targetClass) {
                    return back()->withErrors([
                        'auto_grade' => 'Kelas tujuan tingkat '.($grade + 1)." untuk Kelas {$sourceClass->name} tidak ditemukan.",
                    ]);
                }

                foreach ($students as $student) {
                    $plan[] = [
                        'student_id' => $student->id,
                        'from_classroom_id' => $sourceClass->id,
                        'to_classroom_id' => $targetClass->id,
                        'from_status' => $student->status->value,
                        'to_status' => StudentStatus::Active->value,
                    ];
                }
            }
        }

        if ($plan === []) {
            return back()->withErrors(['auto_grade' => 'Tidak ada siswa aktif yang siap diproses pada mode otomatis.']);
        }

        $batch = DB::transaction(function () use ($plan, $request) {
            $batch = PromotionBatch::create([
                'mode' => 'auto_grade',
                'status' => 'draft',
                'school_year' => now()->format('Y').'/'.(now()->year + 1),
                'created_by' => $request->user()->id,
                'notes' => 'Naik tingkat otomatis seluruh jenjang',
            ]);

            foreach (array_chunk($plan, 500) as $chunk) {
                $rows = array_map(
                    static fn (array $item) => [
                        'promotion_batch_id' => $batch->id,
                        ...$item,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    $chunk
                );
                PromotionItem::insert($rows);
            }

            return $batch;
        });

        return redirect()
            ->route('promotions.index', ['mode' => 'auto_grade'])
            ->with('status', "Draft kenaikan otomatis (#{$batch->id}) dibuat dengan ".count($plan).' siswa. Periksa lalu klik Finalisasi.');
    }

    public function storeRandomCohort(Request $request): RedirectResponse
    {
        abort_unless($this->isManager($request->user()), 403);

        $validated = $request->validate([
            'source_grade' => ['required', 'integer', 'between:1,12'],
            'track' => ['nullable', 'string', 'max:40'],
            'assignments' => ['required', 'array', 'min:1'],
            'assignments.*' => ['required', 'integer', Rule::exists('classrooms', 'id')],
        ]);

        $lockedStudentIds = PromotionItem::query()
            ->whereHas('batch', fn ($q) => $q->where('status', 'draft'))
            ->pluck('student_id')
            ->flip();

        $students = Student::query()
            ->whereIn('id', array_keys($validated['assignments']))
            ->where('status', StudentStatus::Active->value)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($validated['assignments'] as $studentId => $toClassroomId) {
            $studentId = (int) $studentId;
            if ($lockedStudentIds->has($studentId) || ! $students->has($studentId)) {
                continue;
            }

            $student = $students->get($studentId);
            $items[] = [
                'student_id' => $student->id,
                'from_classroom_id' => $student->classroom_id,
                'to_classroom_id' => (int) $toClassroomId,
                'from_status' => $student->status->value,
                'to_status' => StudentStatus::Active->value,
            ];
        }

        if ($items === []) {
            return back()->withErrors(['random_cohort' => 'Tidak ada siswa valid untuk disimpan ke draft acak.']);
        }

        $batch = DB::transaction(function () use ($validated, $items, $request) {
            $batch = PromotionBatch::create([
                'mode' => 'random_cohort',
                'status' => 'draft',
                'school_year' => now()->format('Y').'/'.(now()->year + 1),
                'source_grade' => (int) $validated['source_grade'],
                'track' => ($validated['track'] ?? '') !== '' ? strtoupper((string) $validated['track']) : null,
                'created_by' => $request->user()->id,
                'notes' => 'Acak per angkatan tingkat '.$validated['source_grade'],
            ]);

            foreach (array_chunk($items, 500) as $chunk) {
                $rows = array_map(
                    static fn (array $item) => [
                        'promotion_batch_id' => $batch->id,
                        ...$item,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    $chunk
                );
                PromotionItem::insert($rows);
            }

            return $batch;
        });

        return redirect()
            ->route('promotions.index', ['mode' => 'random_cohort', 'source_grade' => $validated['source_grade']])
            ->with('status', "Draft acak angkatan (#{$batch->id}) berhasil disimpan (".count($items).' siswa).');
    }

    public function pullManual(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'target_classroom_id' => ['required', 'integer', Rule::exists('classrooms', 'id')],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', Rule::exists('students', 'id')],
        ]);

        $targetClassroom = Classroom::where('is_active', true)->findOrFail($validated['target_classroom_id']);

        if (! $this->isManager($user)) {
            abort_unless(
                $user->isWaliKelas() && $targetClassroom->homeroom_teacher_id === $user->id,
                403
            );
        }

        $lockedStudentIds = PromotionItem::query()
            ->whereHas('batch', fn ($q) => $q->where('status', 'draft'))
            ->pluck('student_id')
            ->flip();

        $students = Student::query()
            ->whereIn('id', $validated['student_ids'])
            ->where('status', StudentStatus::Active->value)
            ->where('is_active', true)
            ->where('classroom_id', '!=', $targetClassroom->id)
            ->get();

        $added = DB::transaction(function () use ($targetClassroom, $user, $students, $lockedStudentIds) {
            $batch = PromotionBatch::query()
                ->where('mode', 'manual_pull')
                ->where('status', 'draft')
                ->where('target_classroom_id', $targetClassroom->id)
                ->first();

            if (! $batch) {
                $batch = PromotionBatch::create([
                    'mode' => 'manual_pull',
                    'status' => 'draft',
                    'school_year' => now()->format('Y').'/'.(now()->year + 1),
                    'target_classroom_id' => $targetClassroom->id,
                    'created_by' => $user->id,
                    'notes' => 'Tarik manual ke Kelas '.$targetClassroom->name,
                ]);
            }

            $rows = [];
            $now = now();
            foreach ($students as $student) {
                if ($lockedStudentIds->has($student->id)) {
                    continue;
                }

                $rows[] = [
                    'promotion_batch_id' => $batch->id,
                    'student_id' => $student->id,
                    'from_classroom_id' => $student->classroom_id,
                    'to_classroom_id' => $targetClassroom->id,
                    'from_status' => $student->status->value,
                    'to_status' => StudentStatus::Active->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                PromotionItem::insert($chunk);
            }

            return count($rows);
        });

        return redirect()
            ->route('promotions.index', ['mode' => 'manual_pull', 'target_classroom_id' => $targetClassroom->id])
            ->with('status', "{$added} siswa ditambahkan ke draft Kelas {$targetClassroom->name}.");
    }

    public function removeDraftItem(Request $request, PromotionItem $item): RedirectResponse
    {
        $batch = $item->batch()->with('targetClassroom')->firstOrFail();
        abort_unless($batch->status === 'draft', 422, 'Batch sudah dikunci.');

        $user = $request->user();
        if (! $this->isManager($user)) {
            abort_unless(
                $user->isWaliKelas()
                && $batch->mode === 'manual_pull'
                && $batch->targetClassroom?->homeroom_teacher_id === $user->id,
                403
            );
        }

        $item->delete();

        return redirect()
            ->back()
            ->with('status', 'Siswa dihapus dari draft kenaikan kelas.');
    }

    public function finalize(Request $request, PromotionBatch $batch): RedirectResponse
    {
        abort_unless($batch->status === 'draft', 422, 'Batch ini tidak berstatus draft.');

        $user = $request->user();
        if (! $this->isManager($user)) {
            $batch->loadMissing('targetClassroom');
            abort_unless(
                $user->isWaliKelas()
                && $batch->mode === 'manual_pull'
                && $batch->targetClassroom?->homeroom_teacher_id === $user->id,
                403
            );
        }

        $hasItems = PromotionItem::query()->where('promotion_batch_id', $batch->id)->exists();
        if (! $hasItems) {
            return back()->withErrors(['batch' => 'Batch draft kosong dan tidak dapat difinalisasi.']);
        }

        DB::transaction(function () use ($batch, $user) {
            PromotionItem::query()
                ->where('promotion_batch_id', $batch->id)
                ->orderBy('id')
                ->chunkById(200, function ($items) {
                    foreach ($items as $item) {
                        $toStatus = StudentStatus::from($item->to_status);
                        Student::whereKey($item->student_id)->update([
                            'classroom_id' => $item->to_classroom_id ?? $item->from_classroom_id,
                            'status' => $toStatus->value,
                            'is_active' => $toStatus === StudentStatus::Active,
                        ]);
                    }
                });

            $batch->update([
                'status' => 'finalized',
                'finalized_by' => $user->id,
                'finalized_at' => now(),
            ]);
        });

        return redirect()
            ->back()
            ->with('status', "Batch #{$batch->id} berhasil difinalisasi dan dikunci. Histori presensi lama tetap utuh.");
    }

    public function rollback(Request $request, PromotionBatch $batch): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless($batch->status === 'finalized', 422, 'Hanya batch berstatus finalized yang dapat di-rollback.');

        $postCount = 0;
        if ($batch->finalized_at) {
            $studentIds = PromotionItem::query()
                ->where('promotion_batch_id', $batch->id)
                ->pluck('student_id');

            $postCount = $studentIds->isEmpty()
                ? 0
                : Attendance::query()
                    ->whereIn('student_id', $studentIds)
                    ->whereDate('attendance_date', '>=', $batch->finalized_at->toDateString())
                    ->count();
        }

        DB::transaction(function () use ($batch, $request) {
            PromotionItem::query()
                ->where('promotion_batch_id', $batch->id)
                ->orderBy('id')
                ->chunkById(200, function ($items) {
                    foreach ($items as $item) {
                        $fromStatus = StudentStatus::from($item->from_status);
                        Student::whereKey($item->student_id)->update([
                            'classroom_id' => $item->from_classroom_id,
                            'status' => $fromStatus->value,
                            'is_active' => $fromStatus === StudentStatus::Active,
                        ]);
                    }
                });

            $batch->update([
                'status' => 'rolled_back',
                'rolled_back_by' => $request->user()->id,
                'rolled_back_at' => now(),
            ]);
        });

        $warningNote = $postCount > 0
            ? " Catatan: terdapat {$postCount} entri presensi sejak tanggal finalisasi yang tetap tersimpan."
            : '';

        return redirect()
            ->back()
            ->with('status', "Batch #{$batch->id} berhasil di-rollback ke kelas & status asal.{$warningNote}");
    }

    public function destroy(Request $request, PromotionBatch $batch): RedirectResponse
    {
        abort_unless($batch->status === 'draft', 422, 'Hanya batch berstatus draft yang dapat dihapus.');

        $user = $request->user();
        if (! $this->isManager($user)) {
            $batch->loadMissing('targetClassroom');
            abort_unless(
                $user->isWaliKelas()
                && $batch->mode === 'manual_pull'
                && $batch->targetClassroom?->homeroom_teacher_id === $user->id,
                403
            );
        }

        DB::transaction(function () use ($batch) {
            PromotionItem::query()->where('promotion_batch_id', $batch->id)->delete();
            $batch->delete();
        });

        return redirect()
            ->back()
            ->with('status', "Draft Batch #{$batch->id} berhasil dihapus.");
    }

    /**
     * @param  list<int>  $lockedStudentIds
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRandomPreview(int $sourceGrade, string $track, bool $useTrack, array $lockedStudentIds): Collection
    {
        $sourceClassrooms = Classroom::query()
            ->where('is_active', true)
            ->where('grade_level', $sourceGrade)
            ->when($useTrack && $track !== '', fn ($q) => $q->where('track', $track))
            ->pluck('id');

        $targetClassrooms = Classroom::query()
            ->where('is_active', true)
            ->where('grade_level', $sourceGrade + 1)
            ->when($useTrack && $track !== '', fn ($q) => $q->where('track', $track))
            ->orderBy('name')
            ->get()
            ->values();

        if ($sourceClassrooms->isEmpty() || $targetClassrooms->isEmpty()) {
            return collect();
        }

        $students = Student::query()
            ->with('classroom')
            ->whereIn('classroom_id', $sourceClassrooms)
            ->where('status', StudentStatus::Active->value)
            ->where('is_active', true)
            ->when($lockedStudentIds !== [], fn ($q) => $q->whereNotIn('id', $lockedStudentIds))
            ->get()
            ->shuffle()
            ->values();

        $targetCount = $targetClassrooms->count();

        return $students->map(function (Student $student, int $idx) use ($targetClassrooms, $targetCount) {
            return [
                'student' => $student,
                'to_classroom' => $targetClassrooms->get($idx % $targetCount),
            ];
        });
    }

    /**
     * @param  Collection<int, Classroom>  $targetClassrooms
     */
    private function matchNextGradeClassroom(Classroom $sourceClass, Collection $targetClassrooms, int $sourceGrade): ?Classroom
    {
        $suffix = preg_replace('/^'.preg_quote((string) $sourceGrade, '/').'/', '', $sourceClass->name) ?? '';
        $expectedName = ($sourceGrade + 1).$suffix;

        $exact = $targetClassrooms->first(function (Classroom $c) use ($expectedName, $sourceClass) {
            return strcasecmp($c->name, $expectedName) === 0
                && ($sourceClass->track === null || $c->track === $sourceClass->track);
        });

        if ($exact) {
            return $exact;
        }

        return $targetClassrooms->first(function (Classroom $c) use ($sourceClass) {
            return $sourceClass->track === null || $c->track === $sourceClass->track;
        });
    }
}