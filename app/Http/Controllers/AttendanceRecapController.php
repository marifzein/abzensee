<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\SchoolSemester;
use App\Models\Student;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceRecapController extends Controller
{
    use AuthorizesRequests;

    public function monthly(Request $request): View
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

        $monthOptions = collect();
        $selectedMonth = null;
        $rangeStart = null;
        $rangeEnd = null;
        $rows = collect();
        $totals = $this->emptyTotals();

        if ($selectedClassroom && $selectedSemester) {
            $this->authorize('view', $selectedClassroom);

            $monthOptions = $this->buildMonthOptions($selectedSemester);
            $selectedMonth = $this->resolveSelectedMonth($request->string('month')->toString(), $monthOptions);

            if ($selectedMonth) {
                [$rangeStart, $rangeEnd] = $this->clampMonthToSemester($selectedMonth, $selectedSemester);
                [$rows, $totals] = $this->buildRecap($selectedClassroom, $rangeStart, $rangeEnd);
            }
        }

        return view('recaps.monthly', [
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'monthOptions' => $monthOptions,
            'selectedMonth' => $selectedMonth,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'rows' => $rows,
            'totals' => $totals,
        ]);
    }

    public function exportMonthlyCsv(Request $request): StreamedResponse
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

        $monthOptions = $this->buildMonthOptions($selectedSemester);
        $selectedMonth = $this->resolveSelectedMonth($request->string('month')->toString(), $monthOptions)
            ?? now()->format('Y-m');

        [$rangeStart, $rangeEnd] = $this->clampMonthToSemester($selectedMonth, $selectedSemester);
        [$rows] = $this->buildRecap($selectedClassroom, $rangeStart, $rangeEnd);

        $filename = sprintf(
            'rekap-bulanan-%s-%s.csv',
            str($selectedClassroom->name)->slug(),
            $selectedMonth
        );

        return response()->streamDownload(function () use ($rows, $selectedClassroom, $selectedSemester, $selectedMonth, $rangeStart, $rangeEnd) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kelas',
                $selectedClassroom->name,
                'Bulan',
                $selectedMonth . " ({$rangeStart} s/d {$rangeEnd})",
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
        $totals = $this->emptyTotals();

        if ($selectedClassroom && $selectedSemester) {
            $this->authorize('view', $selectedClassroom);

            [$rows, $totals] = $this->buildRecap(
                $selectedClassroom,
                $selectedSemester->start_date->toDateString(),
                $selectedSemester->end_date->toDateString()
            );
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

        [$rows] = $this->buildRecap(
            $selectedClassroom,
            $selectedSemester->start_date->toDateString(),
            $selectedSemester->end_date->toDateString()
        );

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

    private function buildMonthOptions(SchoolSemester $semester): Collection
    {
        $start = $semester->start_date->copy()->startOfMonth();
        $end = $semester->end_date->copy()->startOfMonth();

        if ($start->gt($end)) {
            return collect();
        }

        $options = collect();
        foreach (CarbonPeriod::create($start, '1 month', $end) as $date) {
            $ym = $date->format('Y-m');
            $options->push([
                'value' => $ym,
                'label' => $date->locale('id')->translatedFormat('F Y'),
            ]);
        }

        return $options;
    }

    private function resolveSelectedMonth(string $requestedMonth, Collection $monthOptions): ?string
    {
        if ($monthOptions->isEmpty()) {
            return null;
        }

        if ($monthOptions->contains('value', $requestedMonth)) {
            return $requestedMonth;
        }

        $currentYm = now()->format('Y-m');
        if ($monthOptions->contains('value', $currentYm)) {
            return $currentYm;
        }

        return $monthOptions->first()['value'];
    }

    private function clampMonthToSemester(string $ym, SchoolSemester $semester): array
    {
        $monthStart = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
        $monthEnd = Carbon::createFromFormat('Y-m', $ym)->endOfMonth();

        $periodStart = $semester->start_date->copy()->startOfDay();
        $periodEnd = $semester->end_date->copy()->endOfDay();

        $clampedStart = $monthStart->lt($periodStart) ? $periodStart : $monthStart;
        $clampedEnd = $monthEnd->gt($periodEnd) ? $periodEnd : $monthEnd;

        return [$clampedStart->toDateString(), $clampedEnd->toDateString()];
    }

    private function emptyTotals(): array
    {
        return [
            'hadir' => 0,
            'terlambat' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alfa' => 0,
            'total_tercatat' => 0,
        ];
    }

    private function buildRecap(Classroom $classroom, string $startDate, string $endDate): array
    {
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

        $totals = $this->emptyTotals();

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