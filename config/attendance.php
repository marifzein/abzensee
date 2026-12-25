<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas Jam Masuk (WIB)
    |--------------------------------------------------------------------------
    |
    | Siswa yang melakukan scan setelah jam ini otomatis berstatus terlambat.
    |
    */
    'cutoff_time' => env('ATTENDANCE_CUTOFF_TIME', '06:45:00'),

    /*
    |--------------------------------------------------------------------------
    | Debounce Scan Gerbang (Detik)
    |--------------------------------------------------------------------------
    |
    | Rentang waktu minimum sebelum kartu QR yang sama diproses ulang di gerbang sama.
    |
    */
    'debounce_seconds' => (int) env('ATTENDANCE_DEBOUNCE_SECONDS', 5),

    /*
    |--------------------------------------------------------------------------
    | Durasi Tampilan Event Display TV (Milidetik)
    |--------------------------------------------------------------------------
    |
    | Lama tampilan kartu hasil scan pada monitor eksternal sebelum kembali standby.
    |
    */
    'display_reset_ms' => (int) env('ATTENDANCE_DISPLAY_RESET_MS', 3500),
];
