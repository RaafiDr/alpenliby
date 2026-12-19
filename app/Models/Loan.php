<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['member_id', 'user_id', 'loan_date', 'created_at'])]
class Loan extends Model
{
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
            'loan_date' => 'date',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the borrowing member.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the staff user who recorded this loan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the borrowed copy items belonging to this loan transaction.
     */
    public function items(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }
}
