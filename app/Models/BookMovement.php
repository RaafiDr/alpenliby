<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'copy_id',
    'moved_at',
    'movement_type',
    'from_shelf_id',
    'to_shelf_id',
    'member_id',
    'loan_item_id',
    'user_id',
    'note',
])]
class BookMovement extends Model
{
    /**
     * Indicates if the model should be timestamped automatically.
     */
    public $timestamps = false;

    /**
     * Enforce append-only semantics on book movements.
     */
    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Kartu pergerakan buku bersifat append-only dan tidak dapat diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Kartu pergerakan buku bersifat append-only dan tidak dapat dihapus.');
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'moved_at' => 'datetime',
            'movement_type' => MovementType::class,
        ];
    }

    /**
     * Get the book copy tracked by this movement.
     */
    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'copy_id');
    }

    /**
     * Get the origin shelf if applicable.
     */
    public function fromShelf(): BelongsTo
    {
        return $this->belongsTo(Shelf::class, 'from_shelf_id');
    }

    /**
     * Get the destination shelf if applicable.
     */
    public function toShelf(): BelongsTo
    {
        return $this->belongsTo(Shelf::class, 'to_shelf_id');
    }

    /**
     * Get the member involved in the movement if applicable.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the staff user who recorded the movement.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
