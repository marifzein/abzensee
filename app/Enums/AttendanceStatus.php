<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Hadir = 'hadir';
    case Terlambat = 'terlambat';
    case Sakit = 'sakit';
    case Izin = 'izin';
    case Alfa = 'alfa';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Terlambat => 'Terlambat',
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
            self::Alfa => 'Alfa',
        };
    }

    public function isPresent(): bool
    {
        return match ($this) {
            self::Hadir, self::Terlambat => true,
            self::Sakit, self::Izin, self::Alfa => false,
        };
    }
}
