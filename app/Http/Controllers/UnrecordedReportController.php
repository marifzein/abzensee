<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UnrecordedReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAccess($request);

        $selectedDate = $request->date('date')?->toDateString() ?? now()->toDateString();
        $selectedClassroomId = $request->integer('classroom_id') ?: null;

        $classrooms = Classroom::query()
            ->where('is_active', true)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $students = $this->getUnrecordedStudents($selectedDate, $selectedClassroomId);

        $incompleteClassroomsCount = $students->pluck('classroom_id')->unique()->count();

        return view('recaps.unrecorded', [
            'selectedDate' => $selectedDate,
            'selectedClassroomId' => $selectedClassroomId,
            'classrooms' => $classrooms,
            'students' => $students,
            'incompleteClassroomsCount' => $incompleteClassroomsCount,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeAccess($request);

        $selectedDate = $request->date('date')?->toDateString() ?? now()->toDateString();
        $selectedClassroomId = $request->integer('classroom_id') ?: null;
        $students = $this->getUnrecordedStudents($selectedDate, $selectedClassroomId);

        $filename = 'siswa-belum-tercatat-' . $selectedDate . '.csv';

        return response()->streamDownload(function () use ($students, $selectedDate) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Tanggal', 'Kelas', 'Wali Kelas', 'NISN', 'Nama Siswa']);

            foreach ($students as $student) {
                fputcsv($handle, [
                    $selectedDate,
                    $student->classroom?->name ?? '-',
                    $student->classroom?->homeroomTeacher?->name ?? '-',
                    $student->nisn ?? '-',
                    $student->name,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function authorizeAccess(Request $request): void
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->isSuperAdmin() || $user->isAdmin() || $user->isKepsek() || $user->isWaliKelas()),
            403
        );
    }

    private function getUnrecordedStudents(string $selectedDate, ?int $classroomId): Collection
    {
        $recordedStudentIds = Attendance::query()
            ->whereDate('attendance_date', $selectedDate)
            ->pluck('student_id');

        return Student::query()
            ->select('students.*')
            ->join('classrooms', 'classrooms.id', '=', 'students.classroom_id')
            ->with('classroom.homeroomTeacher')
            ->where('students.is_active', true)
            ->where('classrooms.is_active', true)
            ->when($classroomId, fn ($q) => $q->where('students.classroom_id', $classroomId))
            ->whereNotIn('students.id', $recordedStudentIds)
            ->orderBy('classrooms.grade_level')
            ->orderBy('classrooms.name')
            ->orderBy('students.name')
            ->get();
    }
}