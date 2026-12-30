<?php

namespace App\Http\Controllers;

use App\Enums\StudentStatus;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-master-data');

        $classroomId = $request->integer('classroom_id');
        $statusFilter = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $classrooms = Classroom::query()
            ->orderByDesc('is_active')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $students = Student::query()
            ->leftJoin('classrooms', 'classrooms.id', '=', 'students.classroom_id')
            ->select('students.*')
            ->with('classroom')
            ->when($classroomId > 0, fn ($query) => $query->where('students.classroom_id', $classroomId))
            ->when($statusFilter !== '', fn ($query) => $query->where('students.status', $statusFilter))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('students.name', 'like', "%{$search}%")
                        ->orWhere('students.nisn', 'like', "%{$search}%");
                });
            })
            ->orderByRaw('classrooms.grade_level IS NULL')
            ->orderBy('classrooms.grade_level')
            ->orderBy('classrooms.name')
            ->orderBy('students.name')
            ->paginate(25)
            ->withQueryString();

        return view('students.index', [
            'students' => $students,
            'classrooms' => $classrooms,
            'statuses' => StudentStatus::cases(),
            'classroomId' => $classroomId,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $statusValues = array_column(StudentStatus::cases(), 'value');

        $validated = $request->validate([
            'nisn' => ['required', 'string', 'max:32', Rule::unique('students', 'nisn')],
            'name' => ['required', 'string', 'max:150'],
            'classroom_id' => ['required', 'integer', Rule::exists('classrooms', 'id')],
            'status' => ['required', 'string', Rule::in($statusValues)],
        ]);

        $status = StudentStatus::from($validated['status']);

        do {
            $qrToken = Str::random(32);
        } while (Student::query()->where('qr_token', $qrToken)->exists());

        Student::create([
            'nisn' => trim((string) $validated['nisn']),
            'name' => trim($validated['name']),
            'classroom_id' => (int) $validated['classroom_id'],
            'qr_token' => $qrToken,
            'status' => $status,
            'is_active' => $status === StudentStatus::Active,
        ]);

        return redirect()
            ->route('students.index', ['classroom_id' => $validated['classroom_id']])
            ->with('status', 'Siswa baru berhasil ditambahkan beserta token QR.');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $statusValues = array_column(StudentStatus::cases(), 'value');

        $validated = $request->validate([
            'nisn' => ['required', 'string', 'max:32', Rule::unique('students', 'nisn')->ignore($student->id)],
            'name' => ['required', 'string', 'max:150'],
            'classroom_id' => ['required', 'integer', Rule::exists('classrooms', 'id')],
            'status' => ['required', 'string', Rule::in($statusValues)],
        ]);

        $status = StudentStatus::from($validated['status']);

        $student->update([
            'nisn' => trim((string) $validated['nisn']),
            'name' => trim($validated['name']),
            'classroom_id' => (int) $validated['classroom_id'],
            'status' => $status,
            'is_active' => $status === StudentStatus::Active,
        ]);

        return redirect()
            ->route('students.index', $request->only(['classroom_id', 'status', 'q']))
            ->with('status', 'Data siswa '.$student->name.' berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Student $student): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $statusValues = array_column(StudentStatus::cases(), 'value');

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in($statusValues)],
        ]);

        $status = StudentStatus::from($validated['status']);

        $student->update([
            'status' => $status,
            'is_active' => $status === StudentStatus::Active,
        ]);

        return redirect()
            ->back()
            ->with('status', 'Status siswa '.$student->name.' diubah menjadi '.$status->label().'.');
    }
}
