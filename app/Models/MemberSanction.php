<?php

namespace App\Models;

use App\Enums\SanctionStatus;
use App\Enums\SanctionType;
use Database\Factories\MemberSanctionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'member_id',
    'type',
    'reason',
    'start_date',
    'end_date',
    'auto_generated',
    'status',
    'created_by',
    'created_at',
])]
class MemberSanction extends Model
{
    /** @use HasFactory<MemberSanctionFactory> */
    use HasFactory;

    /**
     * Indicates if the model should be timestamped automatically.
     */
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SanctionType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'auto_generated' => 'boolean',
            'status' => SanctionStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the sanctioned member.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the staff user who created this sanction manually.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Limit the query to active sanctions only.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', SanctionStatus::Aktif->value);
    }
}
