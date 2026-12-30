<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\SchoolSemester;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FailoverAttendanceController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $user = $request->user();
        $selectedDate = $request->date('date')?->toDateString() ?? now()->toDateString();

        $classrooms = $user->isWaliKelas()
            ? $user->classrooms()->where('is_active', true)->with('homeroomTeacher')->orderBy('grade_level')->orderBy('name')->get()
            : Classroom::query()->where('is_active', true)->with('homeroomTeacher')->orderBy('grade_level')->orderBy('name')->get();

        $requestedClassroomId = $request->integer('classroom_id');
        $selectedClassroom = $classrooms->firstWhere('id', $requestedClassroomId) ?? $classrooms->first();

        $students = collect();
        $attendancesByStudent = collect();
        $summary = [
            'total' => 0,
            'hadir' => 0,
            'terlambat' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alfa' => 0,
            'belum_tercatat' => 0,
        ];
        $canEdit = false;

        $activeSemester = SchoolSemester::query()->with('academicYear')->where('is_active', true)->first();
        $periodLockReason = $this->getPeriodLockReason($activeSemester, $selectedDate);

        if ($selectedClassroom) {
            $this->authorize('view', $selectedClassroom);

            $students = Student::query()
                ->where('classroom_id', $selectedClassroom->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            $attendancesByStudent = Attendance::query()
                ->where('classroom_id', $selectedClassroom->id)
                ->whereDate('attendance_date', $selectedDate)
                ->get()
                ->keyBy('student_id');

            $summary['total'] = $students->count();
            foreach ($students as $student) {
                $record = $attendancesByStudent->get($student->id);
                if (! $record) {
                    $summary['belum_tercatat']++;
                } else {
                    $summary[$record->status->value]++;
                }
            }

            $canEdit = Gate::allows('input-failover-attendance', $selectedClassroom)
                && $periodLockReason === null;
        }

        return view('failover.index', [
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'selectedDate' => $selectedDate,
            'students' => $students,
            'attendancesByStudent' => $attendancesByStudent,
            'summary' => $summary,
            'statuses' => AttendanceStatus::cases(),
            'canEdit' => $canEdit,
            'canDelete' => $user->isAdmin() && $periodLockReason === null,
            'activeSemester' => $activeSemester,
            'periodLockReason' => $periodLockReason,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $statusValues = array_column(AttendanceStatus::cases(), 'value');

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'attendance_date' => ['required', 'date'],
            'fill_remaining_hadir' => ['nullable', 'boolean'],
            'records' => ['required', 'array'],
            'records.*.status' => ['nullable', 'string', Rule::in($statusValues)],
            'records.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $classroom = Classroom::findOrFail($validated['classroom_id']);
        Gate::authorize('input-failover-attendance', $classroom);

        $attendanceDate = Carbon::parse($validated['attendance_date'])->toDateString();

        $activeSemester = SchoolSemester::query()->where('is_active', true)->first();
        $periodLockReason = $this->getPeriodLockReason($activeSemester, $attendanceDate);

        if ($periodLockReason !== null) {
            return redirect()
                ->route('presensi-kelas.index', [
                    'classroom_id' => $classroom->id,
                    'date' => $attendanceDate,
                ])
                ->withInput()
                ->withErrors(['attendance_date' => $periodLockReason]);
        }

        $fillRemainingHadir = $request->boolean('fill_remaining_hadir');

        $user = $request->user();
        $validStudentIds = Student::query()
            ->where('classroom_id', $classroom->id)
            ->where('is_active', true)
            ->pluck('id')
            ->flip();

        $source = $user->isAdmin()
            ? AttendanceSource::AdminManual
            : AttendanceSource::TeacherFailover;

        $existingByStudent = Attendance::query()
            ->where('classroom_id', $classroom->id)
            ->whereDate('attendance_date', $attendanceDate)
            ->get()
            ->keyBy('student_id');

        DB::transaction(function () use ($validated, $validStudentIds, $existingByStudent, $fillRemainingHadir, $classroom, $attendanceDate, $user, $source) {
            foreach ($validStudentIds->keys() as $studentId) {
                $studentId = (int) $studentId;
                $entry = $validated['records'][$studentId] ?? [];
                $statusValue = $entry['status'] ?? null;
                $notes = isset($entry['notes']) ? trim((string) $entry['notes']) : null;
                $existing = $existingByStudent->get($studentId);

                if ($statusValue !== null && $statusValue !== '') {
                    Attendance::updateOrCreate(
                        [
                            'student_id' => $studentId,
                            'attendance_date' => $attendanceDate,
                        ],
                        [
                            'classroom_id' => $classroom->id,
                            'recorded_by' => $user->id,
                            'status' => AttendanceStatus::from($statusValue),
                            'source' => $source,
                            'notes' => $notes !== '' ? $notes : ($existing?->notes),
                        ]
                    );
                    continue;
                }

                if (! $existing && $fillRemainingHadir) {
                    Attendance::create([
                        'student_id' => $studentId,
                        'classroom_id' => $classroom->id,
                        'attendance_date' => $attendanceDate,
                        'recorded_by' => $user->id,
                        'status' => AttendanceStatus::Hadir,
                        'source' => $source,
                        'notes' => $notes !== '' ? $notes : null,
                    ]);
                }
            }
        });

        return redirect()
            ->route('presensi-kelas.index', [
                'classroom_id' => $classroom->id,
                'date' => $attendanceDate,
            ])
            ->with('status', 'Presensi kelas '.$classroom->name.' berhasil disimpan.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $this->authorize('delete', $attendance);

        $classroomId = $attendance->classroom_id;
        $date = $attendance->attendance_date->toDateString();

        $activeSemester = SchoolSemester::query()->where('is_active', true)->first();
        $periodLockReason = $this->getPeriodLockReason($activeSemester, $date);

        if ($periodLockReason !== null) {
            return redirect()
                ->route('presensi-kelas.index', [
                    'classroom_id' => $classroomId,
                    'date' => $date,
                ])
                ->withErrors(['attendance_date' => $periodLockReason]);
        }

        $attendance->delete();

        return redirect()
            ->route('presensi-kelas.index', [
                'classroom_id' => $classroomId,
                'date' => $date,
            ])
            ->with('status', 'Entri presensi berhasil dihapus.');
    }

    private function getPeriodLockReason(?SchoolSemester $activeSemester, string $date): ?string
    {
        if (! $activeSemester) {
            return 'Belum ada semester aktif. Edit dan hapus presensi dikunci.';
        }

        if ($activeSemester->is_locked) {
            return "Semester {$activeSemester->label} sudah dikunci. Presensi bersifat read-only.";
        }

        $start = $activeSemester->start_date->toDateString();
        $end = $activeSemester->end_date->toDateString();

        if ($date < $start || $date > $end) {
            return "Tanggal {$date} di luar rentang semester aktif ({$start} s/d {$end}).";
        }

        return null;
    }
}