<?php

namespace App\Models;

use App\Enums\FineReason;
use App\Enums\FineStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'loan_item_id',
    'member_id',
    'late_days',
    'rate_applied',
    'due_date_ref',
    'amount',
    'reason',
    'status',
    'paid_at',
    'note',
])]
class Fine extends Model
{
    /**
     * Indicates if the model should be timestamped.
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
            'late_days' => 'integer',
            'rate_applied' => 'decimal:2',
            'due_date_ref' => 'date',
            'amount' => 'decimal:2',
            'reason' => FineReason::class,
            'status' => FineStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Get the loan item that generated this fine.
     */
    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class);
    }

    /**
     * Get the member charged with this fine.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
