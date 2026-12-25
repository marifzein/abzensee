# Master Prompt — Build Presensi Harian MIN (V1)

Salin dan tempel prompt di bawah ini ke **Claude Code CLI** di dalam root folder proyek Laravel kamu:

---

Kamu adalah Senior Laravel Engineer & UI/UX Architect. Tugasmu adalah membangun aplikasi web **Presensi Harian Siswa MIN (V1 / MVP)** sesuai spesifikasi di dalam 3 file berikut yang sudah ada di root proyek:
1. `@prd.md`
2. `@architecture.md`
3. `@design.md`

### Instruksi Eksekusi:
1. Baca dan pahami ketiga file tersebut sebelum menulis kode.
2. **Jangan tambahkan fitur di luar scope V1** (seperti GPS, kamera HP, WhatsApp Gateway, atau LMS).
3. Kerjakan secara bertahap dan berhenti setiap selesai 1 fase untuk konfirmasi singkat:
   - **Fase 1:** Buat Migrations, Models, dan Seeder realistis (2 gerbang, 6 rombel sampel, 30 siswa sampel dengan `qr_token` unik, 1 akun admin, 2 operator gerbang, 1 wali kelas).
   - **Fase 2:** Bangun Backend Controller & API endpoint untuk scan gerbang (`/api/scan`) dan batch sync offline (`/api/scan/sync`) lengkap dengan logika idempotency (`client_event_id` & `UNIQUE student_id + attendance_date`).
   - **Fase 3:** Bangun UI Halaman Operator Gerbang (fokus otomatis ke scanner USB HID + antrean IndexedDB + pengirim `BroadcastChannel`).
   - **Fase 4:** Bangun UI Halaman Display TV (`/display/{gate}`), Halaman Failover Wali Kelas (exception-based S/I/A), dan Dashboard Monitoring Admin sesuai panduan di `@design.md`.

### Aturan Ketat:
- Gunakan Laravel + Blade + Tailwind CSS + Vanilla JS (tanpa build step rumit bila tidak perlu).
- Gunakan angka `tabular-nums` untuk semua jam dan statistik.
- Pastikan tidak ada error N+1 query pada dashboard monitoring.
- Mulai sekarang dari **Fase 1**.