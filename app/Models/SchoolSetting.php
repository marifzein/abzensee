<?php

namespace App\Models;

use App\Enums\SchoolLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SchoolSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_name',
        'level',
        'use_track',
        'display_show_photo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => SchoolLevel::class,
            'use_track' => 'boolean',
            'display_show_photo' => 'boolean',
        ];
    }

    public static function current(): self
    {
        try {
            $existing = static::query()->first();
            if ($existing) {
                return $existing;
            }
        } catch (\Throwable) {
            // Fallback bila dipanggil sebelum migrasi selesai.
        }

        return new self([
            'school_name' => 'Madrasah Ibtidaiyah Negeri',
            'level' => SchoolLevel::MiSd,
            'use_track' => false,
            'display_show_photo' => true,
        ]);
    }
}