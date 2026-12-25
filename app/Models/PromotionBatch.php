<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromotionBatch extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'mode',
        'status',
        'school_year',
        'source_grade',
        'target_classroom_id',
        'track',
        'created_by',
        'finalized_by',
        'finalized_at',
        'rolled_back_by',
        'rolled_back_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_grade' => 'integer',
            'finalized_at' => 'datetime',
            'rolled_back_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PromotionItem::class);
    }

    public function targetClassroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'target_classroom_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function rollerBack(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rolled_back_by');
    }
}
