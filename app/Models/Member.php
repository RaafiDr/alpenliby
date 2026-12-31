<?php

namespace App\Models;

use App\Enums\FineStatus;
use App\Enums\MemberStatus;
use App\Enums\ReturnStatus;
use App\Enums\SanctionStatus;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'member_code',
    'qr_token',
    'member_type_id',
    'name',
    'id_number',
    'email',
    'phone',
    'address',
    'photo_url',
    'joined_at',
    'expired_at',
    'status',
    'suspended_until',
    'is_group',
    'contact_person',
    'class_name',
    'academic_year',
])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
            'expired_at' => 'date',
            'suspended_until' => 'date',
            'status' => MemberStatus::class,
            'is_group' => 'boolean',
        ];
    }

    /**
     * Get the member type defining loan rules.
     */
    public function memberType(): BelongsTo
    {
        return $this->belongsTo(MemberType::class);
    }

    /**
     * Get the optional portal user account linked to this member.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the loans made by this member.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * Get all loan items belonging to this member.
     */
    public function loanItems(): HasManyThrough
    {
        return $this->hasManyThrough(LoanItem::class, Loan::class);
    }

    /**
     * Get the fines associated with this member.
     */
    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    /**
     * Get the reservations placed by this member.
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Get the sanctions recorded for this member.
     */
    public function sanctions(): HasMany
    {
        return $this->hasMany(MemberSanction::class);
    }

    /**
     * Get the active sanctions currently affecting this member.
     */
    public function activeSanctions(): HasMany
    {
        return $this->sanctions()->where('status', SanctionStatus::Aktif->value);
    }

    /**
     * Get the library visits recorded for this member.
     */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    /**
     * Get the book purchase suggestions submitted by this member.
     */
    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class);
    }

    /**
     * Count currently active borrowed items for this member.
     */
    public function activeLoanCount(): int
    {
        return $this->loanItems()
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->count();
    }

    /**
     * Calculate the total unpaid fine amount for this member.
     */
    public function unpaidFinesTotal(): float
    {
        return (float) $this->fines()
            ->where('status', FineStatus::BelumBayar->value)
            ->sum('amount');
    }

    /**
     * Determine whether the member card is expired as of today.
     */
    public function isExpired(): bool
    {
        return $this->expired_at !== null && $this->expired_at->isBefore(today());
    }

    /**
     * Build two-letter uppercase initials for avatar fallbacks.
     */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = collect($words)
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'AG';
    }

    /**
     * Resolve a displayable URL for the member's photo if stored or external.
     */
    public function photoDisplayUrl(): ?string
    {
        $path = trim((string) $this->photo_url);
        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', 'data:'])) {
            return $path;
        }

        if (! Storage::disk('public')->exists($path)) {
            return null;
        }

        return route('members.photo', [
            'member' => $this,
            'v' => md5($path),
        ], false);
    }

    /**
     * Build a base64 data URI for embedding the member photo in DomPDF templates.
     */
    public function photoDataUri(): ?string
    {
        $path = trim((string) $this->photo_url);
        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, 'data:')) {
            return $path;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        $contents = $disk->get($path);
        if ($contents === null || $contents === '') {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}
