<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case Graduated = 'graduated';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Graduated => 'Lulus',
            self::Inactive => 'Pindah / Nonaktif',
        };
    }

    public static function fromInput(?string $value): ?self
    {
        if ($value === null || trim($value) === '') {
            return self::Active;
        }

        return match (strtolower(trim($value))) {
            'active', 'aktif' => self::Active,
            'graduated', 'lulus' => self::Graduated,
            'inactive', 'nonaktif', 'pindah', 'tidak aktif' => self::Inactive,
            default => null,
        };
    }
}
