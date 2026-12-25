<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Services\QrCodeSvgGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentQrCardController extends Controller
{
    public function index(Request $request, QrCodeSvgGenerator $qrGenerator): View
    {
        Gate::authorize('manage-master-data');

        $classrooms = Classroom::query()
            ->where('is_active', true)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $requestedClassroomId = $request->integer('classroom_id');
        $selectedClassroom = $classrooms->firstWhere('id', $requestedClassroomId) ?? $classrooms->first();

        $students = collect();
        $qrSvgs = [];

        if ($selectedClassroom) {
            $students = Student::query()
                ->where('classroom_id', $selectedClassroom->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            foreach ($students as $student) {
                $qrSvgs[$student->id] = $qrGenerator->generateSvg($student->qr_token, 84);
            }
        }

        return view('qr-cards.index', [
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'students' => $students,
            'qrSvgs' => $qrSvgs,
        ]);
    }

    public function print(Request $request, QrCodeSvgGenerator $qrGenerator): View
    {
        Gate::authorize('manage-master-data');

        $perPage = in_array($request->integer('per_page'), [8, 10], true)
            ? $request->integer('per_page')
            : 8;

        $studentId = $request->integer('student_id');
        $classroomId = $request->integer('classroom_id');

        if ($studentId > 0) {
            $students = Student::query()
                ->with('classroom')
                ->whereKey($studentId)
                ->where('is_active', true)
                ->get();
            $printTitle = $students->first()
                ? 'Kartu QR — '.$students->first()->name
                : 'Kartu QR Siswa';
        } elseif ($classroomId > 0) {
            $classroom = Classroom::findOrFail($classroomId);
            $students = Student::query()
                ->with('classroom')
                ->where('classroom_id', $classroom->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
            $printTitle = 'Kartu QR Kelas '.$classroom->name;
        } else {
            abort(404, 'Pilih kelas atau siswa untuk mencetak kartu QR.');
        }

        $qrSvgs = [];
        foreach ($students as $student) {
            $qrSvgs[$student->id] = $qrGenerator->generateSvg($student->qr_token, 104);
        }

        return view('qr-cards.print', [
            'schoolName' => SchoolSetting::current()->school_name,
            'printTitle' => $printTitle,
            'perPage' => $perPage,
            'pages' => $students->chunk($perPage),
            'qrSvgs' => $qrSvgs,
        ]);
    }

    public function regenerate(Student $student): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        do {
            $newToken = Str::random(32);
        } while (Student::query()->where('qr_token', $newToken)->exists());

        $student->update([
            'qr_token' => $newToken,
        ]);

        return redirect()
            ->route('qr-cards.index', ['classroom_id' => $student->classroom_id])
            ->with('status', 'QR token untuk '.$student->name.' berhasil diperbarui. Kartu lama tidak lagi berlaku.');
    }
}
