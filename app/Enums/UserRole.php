<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Kepsek = 'kepsek';
    case OperatorGerbang = 'operator_gerbang';
    case WaliKelas = 'wali_kelas';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Kepsek => 'Kepala Madrasah',
            self::OperatorGerbang => 'Operator Gerbang',
            self::WaliKelas => 'Wali Kelas',
        };
    }
}
