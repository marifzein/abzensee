<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolSemester extends Model
{
    protected $fillable = [
        'academic_year_id',
        'term',
        'name',
        'start_date',
        'end_date',
        'is_active',
        'is_locked',
        'locked_at',
    ];

    protected $casts = [
        'term' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getLabelAttribute(): string
    {
        if (! empty($this->name)) {
            return $this->name;
        }

        return $this->term === 1 ? 'Ganjil' : 'Genap';
    }

    public function canEditAttendance(): bool
    {
        return $this->is_active && ! $this->is_locked;
    }
}