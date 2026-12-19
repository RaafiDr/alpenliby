<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['member_id', 'book_id', 'copy_id', 'reserved_at', 'hold_until', 'status'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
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
            'reserved_at' => 'datetime',
            'hold_until' => 'date',
            'status' => ReservationStatus::class,
        ];
    }

    /**
     * Get the member who placed this reservation.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the reserved book title.
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * Get the copy held for this reservation once it is ready for pickup.
     */
    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'copy_id');
    }

    /**
     * Limit the query to reservations still active in the queue.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ReservationStatus::Antre->value,
            ReservationStatus::SiapDiambil->value,
        ]);
    }

    /**
     * Determine whether this reservation is still waiting in the queue.
     */
    public function isWaiting(): bool
    {
        return $this->status === ReservationStatus::Antre;
    }

    /**
     * Determine whether the held copy is ready to be picked up.
     */
    public function isReady(): bool
    {
        return $this->status === ReservationStatus::SiapDiambil;
    }

    /**
     * Determine whether the pickup window has passed.
     */
    public function isHoldExpired(mixed $asOf = null): bool
    {
        if ($this->hold_until === null) {
            return false;
        }

        return $this->hold_until->isBefore($asOf ?? today());
    }
}
