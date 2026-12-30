<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\SchoolSemester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicPeriodController extends Controller
{
    public function index(): View
    {
        $academicYears = AcademicYear::query()
            ->with(['semesters' => fn ($q) => $q->orderBy('term')])
            ->orderByDesc('start_date')
            ->orderByDesc('name')
            ->get();

        return view('academic-periods.index', [
            'academicYears' => $academicYears,
            'activeYear' => $academicYears->firstWhere('is_active', true),
            'activeSemester' => SchoolSemester::query()->with('academicYear')->where('is_active', true)->first(),
            'yearsRange' => range(2000, 2100),
        ]);
    }

    public function storeYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'start_year' => ['required', 'integer', 'between:2000,2100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $startYear = (int) $validated['start_year'];
        $name = $startYear.'/'.($startYear + 1);
        $activate = $request->boolean('is_active');

        if (AcademicYear::where('name', $name)->exists()) {
            return back()->withInput()->withErrors([
                'start_year' => "Tahun ajaran {$name} sudah ada.",
            ]);
        }

        DB::transaction(function () use ($name, $validated, $activate) {
            if ($activate) {
                AcademicYear::query()->update(['is_active' => false]);
            }

            AcademicYear::create([
                'name' => $name,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'is_active' => $activate,
            ]);
        });

        return back()->with('status', "Tahun ajaran {$name} berhasil disimpan.");
    }

    public function activateYear(AcademicYear $academicYear): RedirectResponse
    {
        DB::transaction(function () use ($academicYear) {
            AcademicYear::query()->update(['is_active' => false]);
            $academicYear->update(['is_active' => true]);
        });

        return back()->with('status', "Tahun ajaran {$academicYear->name} diaktifkan.");
    }

    public function storeSemester(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term' => ['required', 'integer', Rule::in([1, 2])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $term = (int) $validated['term'];
        $name = $term === 1 ? 'Ganjil' : 'Genap';
        $activate = $request->boolean('is_active');

        $exists = SchoolSemester::query()
            ->where('academic_year_id', $validated['academic_year_id'])
            ->where('term', $term)
            ->exists();

        if ($exists) {
            return back()->withInput()->withErrors([
                'term' => "Semester {$name} untuk tahun ajaran tersebut sudah ada.",
            ]);
        }

        DB::transaction(function () use ($validated, $term, $name, $activate) {
            if ($activate) {
                SchoolSemester::query()->update(['is_active' => false]);
            }

            SchoolSemester::create([
                'academic_year_id' => $validated['academic_year_id'],
                'term' => $term,
                'name' => $name,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'is_active' => $activate,
                'is_locked' => false,
                'locked_at' => null,
            ]);
        });

        return back()->with('status', "Semester {$name} berhasil disimpan.");
    }

    public function activateSemester(SchoolSemester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester) {
            SchoolSemester::query()->update(['is_active' => false]);
            $semester->update([
                'is_active' => true,
                'is_locked' => false,
                'locked_at' => null,
            ]);
        });

        return back()->with('status', "Semester {$semester->label} ({$semester->academicYear->name}) diaktifkan.");
    }

    public function toggleLock(SchoolSemester $semester): RedirectResponse
    {
        $locking = ! $semester->is_locked;

        $semester->update([
            'is_locked' => $locking,
            'locked_at' => $locking ? now() : null,
            'is_active' => $locking ? false : $semester->is_active,
        ]);

        return back()->with(
            'status',
            $locking
                ? "Semester {$semester->label} dikunci (presensi read-only)."
                : "Kunci semester {$semester->label} dibuka."
        );
    }
}