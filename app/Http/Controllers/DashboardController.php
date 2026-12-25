<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-reports');

        $selectedDate = $request->date('date')?->toDateString() ?? now()->toDateString();
        [$rows, $totals] = $this->buildOverview($selectedDate);

        $incompleteCount = $rows->where('belum_tercatat', '>', 0)->count();

        return view('dashboard.index', [
            'selectedDate' => $selectedDate,
            'rows' => $rows,
            'totals' => $totals,
            'incompleteCount' => $incompleteCount,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('view-reports');

        $selectedDate = $request->date('date')?->toDateString() ?? now()->toDateString();
        [$rows, $totals] = $this->buildOverview($selectedDate);

        $filename = 'rekap-presensi-'.$selectedDate.'.csv';

        return response()->streamDownload(function () use ($rows, $totals, $selectedDate) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter terbaca benar di Microsoft Excel Windows.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Tanggal',
                'Kelas',
                'Wali Kelas',
                'Total Siswa',
                'Hadir',
                'Terlambat',
                'Sakit',
                'Izin',
                'Alfa',
                'Belum Tercatat',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $selectedDate,
                    $row['classroom']->name,
                    $row['classroom']->homeroomTeacher?->name ?? '-',
                    $row['total_siswa'],
                    $row['hadir'],
                    $row['terlambat'],
                    $row['sakit'],
                    $row['izin'],
                    $row['alfa'],
                    $row['belum_tercatat'],
                ]);
            }

            fputcsv($handle, [
                $selectedDate,
                'TOTAL MADRASAH',
                '-',
                $totals['total_siswa'],
                $totals['hadir'],
                $totals['terlambat'],
                $totals['sakit'],
                $totals['izin'],
                $totals['alfa'],
                $totals['belum_tercatat'],
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: \Illuminate\Support\Collection<int, array<string, mixed>>, 1: array<string, int>}
     */
    private function buildOverview(string $selectedDate): array
    {
        $classrooms = Classroom::query()
            ->where('is_active', true)
            ->with('homeroomTeacher')
            ->withCount(['students as active_students_count' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $countsByClassroom = Attendance::query()
            ->whereDate('attendance_date', $selectedDate)
            ->selectRaw('classroom_id, status, COUNT(*) as total')
            ->groupBy('classroom_id', 'status')
            ->get()
            ->groupBy('classroom_id');

        $totals = [
            'total_siswa' => 0,
            'hadir' => 0,
            'terlambat' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alfa' => 0,
            'belum_tercatat' => 0,
        ];

        $rows = $classrooms->map(function (Classroom $classroom) use ($countsByClassroom, &$totals) {
            $statusCounts = [];
            foreach (AttendanceStatus::cases() as $status) {
                $statusCounts[$status->value] = 0;
            }

            foreach ($countsByClassroom->get($classroom->id, collect()) as $item) {
                $key = $item->status instanceof AttendanceStatus ? $item->status->value : (string) $item->status;
                $statusCounts[$key] = (int) $item->total;
            }

            $totalSiswa = (int) $classroom->active_students_count;
            $recorded = array_sum($statusCounts);
            $belumTercatat = max(0, $totalSiswa - $recorded);
            $presentCount = $statusCounts['hadir'] + $statusCounts['terlambat'];
            $persenHadir = $totalSiswa > 0 ? round(($presentCount / $totalSiswa) * 100, 1) : 0.0;

            $totals['total_siswa'] += $totalSiswa;
            $totals['hadir'] += $statusCounts['hadir'];
            $totals['terlambat'] += $statusCounts['terlambat'];
            $totals['sakit'] += $statusCounts['sakit'];
            $totals['izin'] += $statusCounts['izin'];
            $totals['alfa'] += $statusCounts['alfa'];
            $totals['belum_tercatat'] += $belumTercatat;

            return [
                'classroom' => $classroom,
                'total_siswa' => $totalSiswa,
                'hadir' => $statusCounts['hadir'],
                'terlambat' => $statusCounts['terlambat'],
                'sakit' => $statusCounts['sakit'],
                'izin' => $statusCounts['izin'],
                'alfa' => $statusCounts['alfa'],
                'belum_tercatat' => $belumTercatat,
                'persen_hadir' => $persenHadir,
            ];
        });

        return [$rows, $totals];
    }
}
