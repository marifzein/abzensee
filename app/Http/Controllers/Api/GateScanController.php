<?php

namespace App\Http\Controllers\Api;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GateScanController extends Controller
{
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:64'],
            'gate_id' => ['required', 'integer', 'exists:gates,id'],
            'client_event_id' => ['nullable', 'uuid'],
            'scanned_at' => ['nullable', 'date'],
        ]);

        $result = $this->processScanItem($validated, $request->user()?->id);

        return response()->json($result['body'], $result['http_status']);
    }

    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.client_event_id' => ['required', 'uuid'],
            'items.*.qr_token' => ['required', 'string', 'max:64'],
            'items.*.gate_id' => ['required', 'integer', 'exists:gates,id'],
            'items.*.scanned_at' => ['required', 'date'],
        ]);

        $results = [];
        $summary = [
            'synced' => 0,
            'sudah_absen' => 0,
            'tidak_dikenal' => 0,
        ];

        foreach ($validated['items'] as $item) {
            $processed = $this->processScanItem($item, $request->user()?->id);
            $outcome = $processed['body']['outcome'];

            if (in_array($outcome, ['hadir', 'terlambat'], true)) {
                $summary['synced']++;
            } elseif ($outcome === 'sudah_absen') {
                $summary['sudah_absen']++;
            } else {
                $summary['tidak_dikenal']++;
            }

            $results[] = [
                'client_event_id' => $item['client_event_id'],
                ...$processed['body'],
            ];
        }

        return response()->json([
            'results' => $results,
            'summary' => $summary,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{http_status: int, body: array<string, mixed>}
     */
    private function processScanItem(array $payload, ?int $userId): array
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $scannedAt = isset($payload['scanned_at'])
            ? Carbon::parse((string) $payload['scanned_at'])->timezone($timezone)
            : now($timezone);
        $attendanceDate = $scannedAt->toDateString();
        $clientEventId = $payload['client_event_id'] ?? (string) Str::uuid();

        $student = Student::query()
            ->with('classroom')
            ->where('qr_token', trim((string) $payload['qr_token']))
            ->where('is_active', true)
            ->where('status', StudentStatus::Active->value)
            ->first();

        if (! $student) {
            return [
                'http_status' => 404,
                'body' => [
                    'outcome' => 'tidak_dikenal',
                    'message' => 'Kartu QR tidak terdaftar atau siswa nonaktif.',
                    'scanned_at' => $scannedAt->format('H:i:s'),
                ],
            ];
        }

        $existing = $this->findExistingAttendance($student->id, $attendanceDate, $clientEventId);

        if ($existing) {
            return [
                'http_status' => 200,
                'body' => $this->formatAttendancePayload('sudah_absen', $student, $existing),
            ];
        }

        $cutoff = Carbon::parse(
            $attendanceDate.' '.config('attendance.cutoff_time', '06:45:00'),
            $timezone
        );
        $status = $scannedAt->lessThanOrEqualTo($cutoff)
            ? AttendanceStatus::Hadir
            : AttendanceStatus::Terlambat;

        try {
            $attendance = DB::transaction(function () use ($student, $payload, $userId, $attendanceDate, $scannedAt, $status, $clientEventId) {
                return Attendance::create([
                    'student_id' => $student->id,
                    'classroom_id' => $student->classroom_id,
                    'gate_id' => (int) $payload['gate_id'],
                    'recorded_by' => $userId,
                    'attendance_date' => $attendanceDate,
                    'scanned_at' => $scannedAt,
                    'status' => $status,
                    'source' => AttendanceSource::GateScan,
                    'client_event_id' => $clientEventId,
                ]);
            });
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? null;
            $driverCode = $exception->errorInfo[1] ?? null;

            if ($sqlState === '23000' || $driverCode === 1062) {
                $existing = $this->findExistingAttendance($student->id, $attendanceDate, $clientEventId);
                if ($existing) {
                    return [
                        'http_status' => 200,
                        'body' => $this->formatAttendancePayload('sudah_absen', $student, $existing),
                    ];
                }
            }

            throw $exception;
        }

        return [
            'http_status' => 200,
            'body' => $this->formatAttendancePayload($status->value, $student, $attendance),
        ];
    }

    private function findExistingAttendance(int $studentId, string $attendanceDate, ?string $clientEventId): ?Attendance
    {
        return Attendance::query()
            ->where(function ($query) use ($studentId, $attendanceDate, $clientEventId) {
                $query->where(function ($subQuery) use ($studentId, $attendanceDate) {
                    $subQuery->where('student_id', $studentId)
                        ->whereDate('attendance_date', $attendanceDate);
                });

                if ($clientEventId !== null) {
                    $query->orWhere('client_event_id', $clientEventId);
                }
            })
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAttendancePayload(string $outcome, Student $student, Attendance $attendance): array
    {
        return [
            'outcome' => $outcome,
            'status' => $attendance->status->value,
            'status_label' => $attendance->status->label(),
            'student' => [
                'id' => $student->id,
                'nisn' => $student->nisn,
                'name' => $student->name,
                'classroom' => $student->classroom?->name ?? '-',
                'photo_url' => $student->photo_url,
            ],
            'attendance_date' => $attendance->attendance_date->toDateString(),
            'scanned_at' => $attendance->scanned_at?->format('H:i:s') ?? '-',
            'message' => match ($outcome) {
                'hadir' => 'Presensi tercatat tepat waktu.',
                'terlambat' => 'Presensi tercatat melewati batas jam masuk.',
                'sudah_absen' => 'Siswa sudah melakukan presensi hari ini.',
                default => 'Presensi diproses.',
            },
        ];
    }
}
