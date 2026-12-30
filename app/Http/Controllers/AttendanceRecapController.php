<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\SchoolSemester;
use App\Models\Student;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceRecapController extends Controller
{
    use AuthorizesRequests;

    public function semester(Request $request): View
    {
        $user = $request->user();

        $classrooms = $this->allowedClassrooms($user);
        $selectedClassroom = $classrooms->firstWhere('id', $request->integer('classroom_id'))
            ?? $classrooms->first();

        $semesters = SchoolSemester::query()
            ->with('academicYear')
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();

        $selectedSemester = $semesters->firstWhere('id', $request->integer('semester_id'))
            ?? $semesters->firstWhere('is_active', true)
            ?? $semesters->first();

        $rows = collect();
        $totals = [
            'hadir' => 0,
            'terlambat' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alfa' => 0,
            'total_tercatat' => 0,
        ];

        if ($selectedClassroom && $selectedSemester) {
            $this->authorize('view', $selectedClassroom);

            [$rows, $totals] = $this->buildSemesterRecap($selectedClassroom, $selectedSemester);
        }

        return view('recaps.semester', [
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'rows' => $rows,
            'totals' => $totals,
        ]);
    }

    public function exportSemesterCsv(Request $request): StreamedResponse
    {
        $user = $request->user();

        $classrooms = $this->allowedClassrooms($user);
        $selectedClassroom = $classrooms->firstWhere('id', $request->integer('classroom_id'))
            ?? $classrooms->firstOrFail();
        $this->authorize('view', $selectedClassroom);

        $semesters = SchoolSemester::query()->with('academicYear')->orderByDesc('start_date')->get();
        $selectedSemester = $semesters->firstWhere('id', $request->integer('semester_id'))
            ?? $semesters->firstWhere('is_active', true)
            ?? $semesters->firstOrFail();

        [$rows] = $this->buildSemesterRecap($selectedClassroom, $selectedSemester);

        $filename = sprintf(
            'rekap-semester-%s-%s.csv',
            str($selectedClassroom->name)->slug(),
            str($selectedSemester->label ?? $selectedSemester->id)->slug()
        );

        return response()->streamDownload(function () use ($rows, $selectedClassroom, $selectedSemester) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kelas',
                $selectedClassroom->name,
                'Semester',
                ($selectedSemester->label ?? 'Semester') . ' (' . ($selectedSemester->academicYear?->name ?? '-') . ')',
            ]);
            fputcsv($handle, []);
            fputcsv($handle, ['No', 'NISN', 'Nama Siswa', 'Hadir', 'Terlambat', 'Sakit', 'Izin', 'Alfa', 'Total Tercatat', '% Hadir']);

            foreach ($rows as $index => $row) {
                fputcsv($handle, [
                    $index + 1,
                    $row['student']->nisn,
                    $row['student']->name,
                    $row['hadir'],
                    $row['terlambat'],
                    $row['sakit'],
                    $row['izin'],
                    $row['alfa'],
                    $row['total_tercatat'],
                    number_format($row['persentase_hadir'], 1) . '%',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function allowedClassrooms($user)
    {
        return $user->isWaliKelas()
            ? $user->classrooms()->where('is_active', true)->with('homeroomTeacher')->orderBy('grade_level')->orderBy('name')->get()
            : Classroom::query()->where('is_active', true)->with('homeroomTeacher')->orderBy('grade_level')->orderBy('name')->get();
    }

    private function buildSemesterRecap(Classroom $classroom, SchoolSemester $semester): array
    {
        $startDate = $semester->start_date->toDateString();
        $endDate = $semester->end_date->toDateString();

        $students = Student::query()
            ->where('classroom_id', $classroom->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $counts = Attendance::query()
            ->select('student_id', 'status', DB::raw('COUNT(*) as total'))
            ->where('classroom_id', $classroom->id)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->groupBy('student_id', 'status')
            ->get()
            ->groupBy('student_id');

        $totals = [
            'hadir' => 0,
            'terlambat' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alfa' => 0,
            'total_tercatat' => 0,
        ];

        $rows = $students->map(function ($student) use ($counts, &$totals) {
            $studentRows = $counts->get($student->id, collect());
            $map = [];

            foreach (AttendanceStatus::cases() as $status) {
                $map[$status->value] = 0;
            }

            foreach ($studentRows as $item) {
                $key = $item->status instanceof AttendanceStatus ? $item->status->value : (string) $item->status;
                if (array_key_exists($key, $map)) {
                    $map[$key] = (int) $item->total;
                }
            }

            $totalTercatat = $map['hadir'] + $map['terlambat'] + $map['sakit'] + $map['izin'] + $map['alfa'];
            $hadirEfektif = $map['hadir'] + $map['terlambat'];
            $persentaseHadir = $totalTercatat > 0 ? ($hadirEfektif / $totalTercatat) * 100 : 0.0;

            foreach (['hadir', 'terlambat', 'sakit', 'izin', 'alfa'] as $field) {
                $totals[$field] += $map[$field];
            }
            $totals['total_tercatat'] += $totalTercatat;

            return [
                'student' => $student,
                'hadir' => $map['hadir'],
                'terlambat' => $map['terlambat'],
                'sakit' => $map['sakit'],
                'izin' => $map['izin'],
                'alfa' => $map['alfa'],
                'total_tercatat' => $totalTercatat,
                'persentase_hadir' => $persentaseHadir,
            ];
        });

        return [$rows, $totals];
    }
}