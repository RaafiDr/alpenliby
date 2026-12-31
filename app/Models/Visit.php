<?php

namespace App\Models;

use App\Enums\VisitMethod;
use App\Enums\VisitPurpose;
use Database\Factories\VisitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'member_id',
    'visitor_name',
    'guest_institution',
    'guest_position',
    'visited_at',
    'purpose',
    'purpose_note',
    'method',
    'recorded_by',
])]
class Visit extends Model
{
    /** @use HasFactory<VisitFactory> */
    use HasFactory;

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
            'visited_at' => 'datetime',
            'purpose' => VisitPurpose::class,
            'method' => VisitMethod::class,
        ];
    }

    /**
     * Get the member who visited the library, if any.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the staff member who recorded this visit.
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Get the displayed visitor name for either a member or a guest.
     */
    public function displayName(): string
    {
        return $this->member?->name ?? $this->visitor_name ?? 'Tamu';
    }

    /**
     * Get the displayed purpose text, preferring manual guest notes when present.
     */
    public function displayPurpose(): string
    {
        $note = trim((string) $this->purpose_note);
        if ($note !== '') {
            return $note;
        }

        return $this->purpose?->label() ?? '-';
    }

    /**
     * Get the formatted institution and position label for a guest visit.
     */
    public function guestAffiliation(): ?string
    {
        $parts = array_filter([
            trim((string) $this->guest_position),
            trim((string) $this->guest_institution),
        ], fn (string $value): bool => $value !== '');

        return $parts !== [] ? implode(' — ', $parts) : null;
    }
}
