<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassroomManagementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-master-data');

        $setting = SchoolSetting::current();

        $classrooms = Classroom::query()
            ->with('homeroomTeacher')
            ->withCount(['students as active_students_count' => fn ($query) => $query->where('is_active', true)])
            ->orderByDesc('is_active')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $teachers = User::query()
            ->where('role', UserRole::WaliKelas->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('classrooms.index', [
            'classrooms' => $classrooms,
            'teachers' => $teachers,
            'setting' => $setting,
            'grades' => $setting->level->grades(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $setting = SchoolSetting::current();
        $minGrade = $setting->level->minGrade();
        $maxGrade = $setting->level->maxGrade();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:32', Rule::unique('classrooms', 'name')],
            'grade_level' => ['required', 'integer', "between:{$minGrade},{$maxGrade}"],
            'track' => ['nullable', 'string', 'max:40'],
            'homeroom_teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::WaliKelas->value)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $track = isset($validated['track']) ? trim((string) $validated['track']) : null;

        Classroom::create([
            'name' => strtoupper(trim($validated['name'])),
            'grade_level' => (int) $validated['grade_level'],
            'track' => $setting->use_track && $track !== '' ? strtoupper($track) : null,
            'homeroom_teacher_id' => $validated['homeroom_teacher_id'] ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('classrooms.index')
            ->with('status', 'Kelas baru berhasil ditambahkan.');
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $setting = SchoolSetting::current();
        $minGrade = $setting->level->minGrade();
        $maxGrade = $setting->level->maxGrade();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:32', Rule::unique('classrooms', 'name')->ignore($classroom->id)],
            'grade_level' => ['required', 'integer', "between:{$minGrade},{$maxGrade}"],
            'track' => ['nullable', 'string', 'max:40'],
            'homeroom_teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::WaliKelas->value)],
        ]);

        $track = isset($validated['track']) ? trim((string) $validated['track']) : null;

        $classroom->update([
            'name' => strtoupper(trim($validated['name'])),
            'grade_level' => (int) $validated['grade_level'],
            'track' => $setting->use_track && $track !== '' ? strtoupper($track) : $classroom->track,
            'homeroom_teacher_id' => $validated['homeroom_teacher_id'] ?: null,
        ]);

        return redirect()
            ->route('classrooms.index')
            ->with('status', 'Data Kelas '.$classroom->name.' berhasil diperbarui.');
    }

    public function toggle(Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $classroom->update([
            'is_active' => ! $classroom->is_active,
        ]);

        $label = $classroom->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('classrooms.index')
            ->with('status', 'Kelas '.$classroom->name.' berhasil '.$label.'.');
    }
}
