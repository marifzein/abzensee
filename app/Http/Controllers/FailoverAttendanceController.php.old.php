<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\SchoolSemester;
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

            $canEdit = Gate::allows('input-failover-attendance', $selectedClassroom);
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
            'canDelete' => $user->isAdmin(),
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

        $fillRemainingHadir = $request->boolean('fill_remaining_hadir');

        $classroom = Classroom::findOrFail($validated['classroom_id']);
        Gate::authorize('input-failover-attendance', $classroom);

        $user = $request->user();
        $attendanceDate = $validated['attendance_date'];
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
            ->route('failover.index', [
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

        $attendance->delete();

        return redirect()
            ->route('failover.index', [
                'classroom_id' => $classroomId,
                'date' => $date,
            ])
            ->with('status', 'Entri presensi berhasil dihapus.');
    }
}
