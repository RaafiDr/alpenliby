<?php

namespace App\Models;

use App\Enums\ReturnStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'loan_id',
    'copy_id',
    'due_date',
    'due_date_original',
    'adjust_note',
    'renew_count',
    'returned_at',
    'return_status',
])]
class LoanItem extends Model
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
            'due_date' => 'date',
            'due_date_original' => 'date',
            'returned_at' => 'date',
            'renew_count' => 'integer',
            'return_status' => ReturnStatus::class,
        ];
    }

    /**
     * Get the parent loan transaction.
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    /**
     * Get the borrowed physical copy.
     */
    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'copy_id');
    }

    /**
     * Get the fines associated with this loan item.
     */
    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    /**
     * Determine whether this loan item is still actively borrowed.
     */
    public function isActive(): bool
    {
        return $this->return_status === ReturnStatus::Dipinjam;
    }
}
