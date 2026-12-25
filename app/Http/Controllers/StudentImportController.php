<?php

namespace App\Http\Controllers;

use App\Enums\StudentStatus;
use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Services\SpreadsheetImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController extends Controller
{
    public function downloadTemplate(): StreamedResponse
    {
        Gate::authorize('manage-master-data');

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar kolom teks tetap rapi di Excel Windows.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['nisn', 'nama', 'kelas', 'jurusan', 'status']);
            fputcsv($handle, ['0150000101', 'Ahmad Zaki', '1A', '', 'active']);
            fputcsv($handle, ['0150000102', 'Fatimah Az-Zahra', '2A', '', 'active']);
            fclose($handle);
        }, 'template-import-siswa.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request, SpreadsheetImportService $importer): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
        ]);

        $file = $validated['file'];
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'txt') {
            $extension = 'csv';
        }

        try {
            $rows = $importer->parse($file->getRealPath(), $extension);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('students.index')
                ->withErrors(['file' => $exception->getMessage()]);
        }

        if ($rows === []) {
            return redirect()
                ->route('students.index')
                ->withErrors(['file' => 'File import kosong atau tidak memiliki baris data.']);
        }

        $setting = SchoolSetting::current();
        $classroomsByName = Classroom::query()
            ->get()
            ->keyBy(fn (Classroom $c) => strtoupper(trim($c->name)));

        $existingNisns = Student::query()
            ->pluck('nisn')
            ->map(static fn ($nisn) => trim((string) $nisn))
            ->flip();

        $seenInFile = [];
        $errors = [];
        $prepared = [];

        foreach ($rows as $row) {
            $rowNum = $row['_row_number'] ?? '?';
            $nisn = $importer->normalizeNisn($row['nisn'] ?? '');
            $name = trim((string) ($row['nama'] ?? $row['name'] ?? ''));
            $className = strtoupper(trim((string) ($row['kelas'] ?? $row['classroom'] ?? '')));
            $rawTrack = strtoupper(trim((string) ($row['jurusan'] ?? $row['track'] ?? '')));
            $rawStatus = $row['status'] ?? null;

            if ($nisn === '') {
                $errors[] = "Baris {$rowNum}: NISN wajib diisi.";
                continue;
            }

            if (isset($seenInFile[$nisn])) {
                $errors[] = "Baris {$rowNum}: NISN {$nisn} duplikat di dalam file.";
                continue;
            }
            $seenInFile[$nisn] = true;

            if ($existingNisns->has($nisn)) {
                $errors[] = "Baris {$rowNum}: NISN {$nisn} sudah terdaftar di database.";
                continue;
            }

            if ($name === '') {
                $errors[] = "Baris {$rowNum}: Nama siswa wajib diisi.";
                continue;
            }

            $classroom = $classroomsByName->get($className);
            if (! $classroom) {
                $errors[] = "Baris {$rowNum}: Kelas '{$className}' tidak ditemukan.";
                continue;
            }

            if ($setting->use_track && $rawTrack !== '' && $classroom->track && strtoupper($classroom->track) !== $rawTrack) {
                $errors[] = "Baris {$rowNum}: Jurusan '{$rawTrack}' tidak sesuai dengan jurusan Kelas {$classroom->name} ({$classroom->track}).";
                continue;
            }

            $status = StudentStatus::fromInput($rawStatus);
            if (! $status) {
                $errors[] = "Baris {$rowNum}: Status '{$rawStatus}' tidak dikenal (gunakan active, graduated, atau inactive).";
                continue;
            }

            $prepared[] = [
                'nisn' => $nisn,
                'name' => $name,
                'classroom_id' => $classroom->id,
                'status' => $status,
                'is_active' => $status === StudentStatus::Active,
            ];
        }

        if ($errors !== []) {
            return redirect()
                ->route('students.index')
                ->withErrors(['file' => array_slice($errors, 0, 10)]);
        }

        DB::transaction(function () use ($prepared) {
            foreach ($prepared as $item) {
                do {
                    $token = Str::random(32);
                } while (Student::query()->where('qr_token', $token)->exists());

                Student::create([
                    ...$item,
                    'qr_token' => $token,
                ]);
            }
        });

        return redirect()
            ->route('students.index')
            ->with('status', count($prepared).' siswa berhasil diimpor beserta token QR.');
    }
}
