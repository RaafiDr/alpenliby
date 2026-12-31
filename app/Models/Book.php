<?php

namespace App\Models;

use App\Enums\CopyStatus;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'inventory_number',
    'entry_date',
    'isbn',
    'title',
    'author',
    'publish_city',
    'publisher',
    'year',
    'category_id',
    'call_number',
    'source',
    'price',
    'entry_month',
    'description',
    'cover_url',
])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'year' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    /**
     * Get the category this book belongs to.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get all physical copies of this book.
     */
    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    /**
     * Get currently available physical copies of this book.
     */
    public function availableCopies(): HasMany
    {
        return $this->copies()->where('status', CopyStatus::Tersedia->value);
    }

    /**
     * Get the reservation queue for this book title.
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Get purchase requests resolved to this book.
     */
    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class);
    }

    /**
     * Resolve a displayable cover URL from local public storage or an external URL.
     */
    public function coverDisplayUrl(): ?string
    {
        $path = trim((string) $this->cover_url);
        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', 'data:'])) {
            return $path;
        }

        if (! Storage::disk('public')->exists($path)) {
            return null;
        }

        return route('books.cover', [
            'book' => $this,
            'v' => md5($path),
        ], false);
    }

    /**
     * Determine whether this book was added recently within the given day window.
     */
    public function isNewArrival(int $days = 30): bool
    {
        return $this->created_at !== null && $this->created_at->greaterThanOrEqualTo(now()->subDays($days));
    }
}
