# PRD V1 — Sistem Presensi Harian Siswa MIN

## 1. Tujuan & Konteks Produk
Membangun aplikasi web presensi harian siswa untuk Madrasah Ibtidaiyah Negeri (MIN) yang cepat, hemat biaya (open-source stack), tahan gangguan Wi-Fi, dan siap dipakai setiap pagi secara konsisten.

- **Stack Utama:** Laravel, Blade, Tailwind CSS, MariaDB (tanpa biaya lisensi pihak ketiga).
- **Target Pengguna:** Operator Gerbang (Guru Piket), Wali Kelas, dan Admin/Kepala Madrasah.
- **Skala Operasional:**
  - Kelas 2–6: 30 rombel (~750 siswa).
  - Kelas 1: Lokasi terpisah (tetap terakomodasi via akun/gerbang terpisah atau input wali kelas).
  - Jam datang: **06:00 – 06:45 WIB** (melewati `06:45:00` otomatis berstatus `terlambat`).

## 2. Arsitektur Perangkat (Hardware)
- **Jumlah Gerbang:** 2 gerbang aktif (Gerbang Depan & Gerbang Belakang).
- **Perangkat per Gerbang:**
  - 1 PC/Laptop operator.
  - 1 USB 2D omni-directional barcode scanner (mode keyboard HID / *plug-and-play*).
  - 1 Monitor/TV eksternal (menghadap siswa untuk umpan balik visual).
- **Prinsip Tanpa GPS:** Karena menggunakan scanner meja USB di lokasi tetap, halaman scan **tidak menggunakan Geolocation/GPS browser**. Autentikasi cukup menggunakan login akun operator/token perangkat gerbang.

## 3. Ruang Lingkup Fitur V1 (MVP)

### A. Kios Scan Gerbang (Operator + TV Display)
- Input otomatis selalu fokus ke kolom tersembunyi untuk menangkap karakter dari scanner USB (diakhiri tombol `Enter`).
- **Anti-Double Scan (Debounce):** Mengabaikan scan ulang dari kartu QR yang sama dalam rentang waktu 5 detik di gerbang yang sama.
- **Layar Display Siswa (TV Eksternal):**
  - Terhubung dengan tab operator di PC yang sama via `BroadcastChannel` API.
  - Menampilkan 4 status jelas: `HADIR`, `TERLAMBAT`, `SUDAH ABSEN`, dan `TIDAK DIKENAL`.
  - Otomatis kembali ke mode *Standby* setelah 3,5 detik.

### B. Mekanisme Offline & Failover
- **Offline Queue (IndexedDB):** Jika koneksi Wi-Fi/server terputus saat scan berlangsung, data scan disimpan sementara di browser (IndexedDB) dengan penanda waktu lokal (`scanned_at`) dan `client_event_id` (UUID) agar anti-duplikat saat sinkronisasi ulang.
- **Auto-Sync:** Saat koneksi kembali normal, antrean IndexedDB dikirim secara bertahap ke server.
- **Failover Wali Kelas (Exception-Based):** Jika listrik/perangkat gerbang mati total, wali kelas membuka halaman rekap kelasnya dan **hanya menginput siswa yang tidak hadir (`S` / `I` / `A`)**. Siswa lainnya otomatis dianggap `Hadir`.

### C. Manajemen Data & Laporan Dasar
- Master data: Kelas/Rombel, Siswa (NISN, Nama, Kelas, `qr_token` unik), dan Akun (Admin, Operator Gerbang, Wali Kelas).
- Cetak kartu QR siswa (format PDF/HTML siap cetak per kelas).
- Dashboard Kepala Madrasah: Ringkasan angka hari ini, daftar kelas yang belum lengkap, dan ekspor rekap harian/bulanan ke Excel/CSV.

## 4. Di Luar Ruang Lingkup V1 (Out of Scope)
- Integrasi WhatsApp Gateway / Notifikasi otomatis ke orang tua.
- Pengenalan wajah (*Face Recognition*) atau kamera HP mandiri siswa.
- Multi-scanner USB dalam 1 PC yang sama.
- Fitur LMS, E-Ujian/CBT, atau Portal Kelulusan.