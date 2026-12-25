# Architecture & Technical Spec — Presensi Harian MIN

## 1. Tech Stack
- **Backend:** Laravel 11+ (PHP 8.2+)
- **Database:** MariaDB 10.6+
- **Frontend:** Blade Templates + Tailwind CSS + Vanilla JS (atau Alpine.js ringan)
- **Offline Storage:** Browser IndexedDB (untuk antrean scan gerbang)
- **Display Sync:** `BroadcastChannel('min_attendance_display')`

## 2. Skema Database Inti (MariaDB)

### `classrooms`
- `id` (BIGINT, PK)
- `name` (VARCHAR, contoh: `4A`, `2C`)
- `grade_level` (TINYINT, 1–6)
- `homeroom_teacher_id` (BIGINT, FK ke `users.id`, nullable)

### `students`
- `id` (BIGINT, PK)
- `nisn` (VARCHAR, UNIQUE)
- `name` (VARCHAR)
- `classroom_id` (BIGINT, FK ke `classrooms.id`)
- `qr_token` (VARCHAR(64), UNIQUE, INDEX) — *Random string, bukan NISN mentah agar aman.*
- `is_active` (BOOLEAN, default: true)

### `gates`
- `id` (BIGINT, PK)
- `name` (VARCHAR, contoh: `Gerbang Depan`, `Gerbang Belakang`)
- `code` (VARCHAR, UNIQUE)

### `attendance_records`
- `id` (BIGINT, PK)
- `student_id` (BIGINT, FK ke `students.id`)
- `classroom_id` (BIGINT, FK ke `classrooms.id`)
- `gate_id` (BIGINT, FK ke `gates.id`, nullable jika input wali kelas)
- `attendance_date` (DATE)
- `scanned_at` (DATETIME, nullable)
- `status` (ENUM: `hadir`, `terlambat`, `sakit`, `izin`, `alfa`)
- `source` (ENUM: `gate_scan`, `teacher_failover`, `admin_manual`)
- `client_event_id` (UUID, UNIQUE, nullable) — *Kunci idempotency untuk sync offline.*
- `UNIQUE(student_id, attendance_date)` — *Mencegah double entry di hari yang sama.*

## 3. Aturan Bisnis & Anti-Race Condition
1. **Validasi Waktu:** `cutoff_time` default `06:45:00` WIB (disimpan di `.env` atau tabel `settings`).
   - `scanned_at <= 06:45:00` → `hadir`
   - `scanned_at > 06:45:00` → `terlambat`
2. **Idempotency Endpoint (`POST /api/scan` & `POST /api/scan/sync`):**
   - Server selalu cek `client_event_id` dan kombinasi `(student_id, attendance_date)`.
   - Jika sudah ada record pada tanggal tersebut, kembalikan status `sudah_absen` tanpa menimpa jam scan pertama (HTTP 200).
3. **Prioritas Offline Sync:**
   - Saat gerbang offline, browser menyimpan payload `{ client_event_id, qr_token, scanned_at, gate_id }` ke IndexedDB.
   - Ketika `navigator.onLine` kembali `true`, kirim array maksimal 50 item per batch ke `/api/scan/sync`.