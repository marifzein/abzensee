# Design System — Presensi Harian MIN

## 1. Prinsip Utama
Antarmuka harus bersih, profesional, cepat dibaca dari jarak jauh (untuk TV display), dan **menghindari ciri khas "AI Slop"**:
- **DILARANG:** Kartu KPI dengan gradasi ungu/biru/toska mencolok, *banner greeting* raksasa ("Halo Admin! 👋"), atau *glassmorphism* berlebihan.
- **DILARANG:** Menumpuk banyak *pill/badge* kapsul pastel ber-border tebal untuk setiap informasi kecil.
- **GUNAKAN:** Surface layering lembut (`#F4F5F2` latar, `#FFFFFF` permukaan kartu), tipografi tajam (`Inter`), dan angka `tabular-nums`.

## 2. Palet Warna
- **Latar Utama (Paper):** `#F4F5F2`
- **Permukaan Kartu:** `#FFFFFF` dengan border halus `border-slate-200/80` (tanpa shadow berat).
- **Teks Utama (Ink):** `#0F172A`
- **Aksen Utama (Madrasah Green):** `#0F5C4E`
- **Status Semantik (Hanya muncul saat ada event):**
  - `Hadir`: Emerald (`#047857`)
  - `Terlambat`: Amber (`#B45309`)
  - `Error / Tidak Dikenal`: Rose (`#BE123C`)

## 3. Aturan Khusus Halaman Display TV (Gerbang)
- Tanpa tombol simulasi di mode produksi.
- Tanpa fitur kamera atau GPS prompt.
- Mode Standby menampilkan jam digital besar, nama gerbang, batas jam masuk, dan bingkai panduan QR sederhana yang proporsional.
- Saat scan berhasil, tampilkan nama siswa dan kelas ekstra besar selama 3,5 detik dengan indikator garis aksen kiri dan *progress bar* tipis di atas.