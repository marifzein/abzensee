<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentPhotoController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-master-data');

        $classroomId = $request->integer('classroom_id');
        $search = trim($request->string('q')->toString());
        $onlyEmpty = $request->boolean('only_empty');

        $classrooms = Classroom::query()
            ->with('homeroomTeacher:id,name')
            ->orderByDesc('is_active')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $students = Student::query()
            ->with(['classroom.homeroomTeacher:id,name'])
            ->where('is_active', true)
            ->when($classroomId > 0, fn ($q) => $q->where('classroom_id', $classroomId))
            ->when($onlyEmpty, fn ($q) => $q->where(function ($sub) {
                $sub->whereNull('photo_path')->orWhere('photo_path', '');
            }))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('student-photos.index', [
            'students' => $students,
            'classrooms' => $classrooms,
            'classroomId' => $classroomId,
            'search' => $search,
            'onlyEmpty' => $onlyEmpty,
        ]);
    }

    public function store(Request $request, Student $student): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $request->validate([
            // 'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $file = $request->file('photo');
        $newPath = $this->convertAndSaveWebp($file->getRealPath(), $student->nisn);

        if ($student->photo_path && Storage::disk('public')->exists($student->photo_path)) {
            Storage::disk('public')->delete($student->photo_path);
        }

        $student->update([
            'photo_path' => $newPath,
        ]);

        return redirect()
            ->back()
            ->with('status', 'Foto '.$student->name.' berhasil disimpan (WebP).');
    }

    public function destroy(Student $student): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        if ($student->photo_path && Storage::disk('public')->exists($student->photo_path)) {
            Storage::disk('public')->delete($student->photo_path);
        }

        $student->update(['photo_path' => null]);

        return redirect()
            ->back()
            ->with('status', 'Foto '.$student->name.' berhasil dihapus.');
    }

    /**
     * Resize (maks 600px) dan konversi otomatis ke WebP memakai GD bawaan PHP.
     */
    private function convertAndSaveWebp(string $sourcePath, string $nisn): string
    {
        $info = getimagesize($sourcePath);
        if (! $info) {
            abort(422, 'File gambar tidak valid.');
        }

        [$width, $height, $type] = $info;

        $src = match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => imagecreatefromwebp($sourcePath),
            default => abort(422, 'Format gambar tidak didukung.'),
        };

        // Koreksi orientasi EXIF khusus foto dari kamera HP (JPEG)
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            $orientation = $exif['Orientation'] ?? 1;
            $rotated = match ($orientation) {
                3 => imagerotate($src, 180, 0),
                6 => imagerotate($src, -90, 0),
                8 => imagerotate($src, 90, 0),
                default => null,
            };
            if ($rotated) {
                imagedestroy($src);
                $src = $rotated;
                $width = imagesx($src);
                $height = imagesy($src);
            }
        }

        $maxSize = 600;
        $scale = min($maxSize / max($width, 1), $maxSize / max($height, 1), 1);
        $newWidth = (int) round($width * $scale);
        $newHeight = (int) round($height * $scale);

        $dst = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $filename = 'students/'.Str::slug($nisn).'-'.Str::lower(Str::random(6)).'.webp';
        $fullPath = Storage::disk('public')->path($filename);

        if (! is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0755, true);
        }

        if (! function_exists('imagewebp')) {
            imagedestroy($src);
            imagedestroy($dst);
            abort(500, 'Ekstensi GD WebP belum aktif di server PHP.');
        }

        imagewebp($dst, $fullPath, 80);

        imagedestroy($src);
        imagedestroy($dst);

        return $filename;
    }
}