<?php

namespace App\Models;

use App\Enums\CopyCondition;
use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\ReturnStatus;
use Database\Factories\BookCopyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'book_id',
    'barcode',
    'qr_token',
    'label_printed_at',
    'shelf_id',
    'location',
    'condition_',
    'status',
])]
class BookCopy extends Model
{
    /** @use HasFactory<BookCopyFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'label_printed_at' => 'datetime',
            'location' => CopyLocation::class,
            'condition_' => CopyCondition::class,
            'status' => CopyStatus::class,
        ];
    }

    /**
     * Get the parent book title.
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * Get the home shelf of this physical copy.
     */
    public function shelf(): BelongsTo
    {
        return $this->belongsTo(Shelf::class);
    }

    /**
     * Get the append-only movement history for this copy.
     */
    public function movements(): HasMany
    {
        return $this->hasMany(BookMovement::class, 'copy_id')->latest('moved_at')->latest('id');
    }

    /**
     * Get all loan items referencing this copy.
     */
    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class, 'copy_id');
    }

    /**
     * Get the reservations referencing this physical copy.
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'copy_id');
    }

    /**
     * Get the currently active loan item for this copy if borrowed.
     */
    public function activeLoanItem(): HasOne
    {
        return $this->hasOne(LoanItem::class, 'copy_id')
            ->where('return_status', ReturnStatus::Dipinjam->value);
    }
}
