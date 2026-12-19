<?php

namespace App\Models;

use Database\Factories\MemberTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'max_loans', 'loan_days', 'max_renewals', 'fine_per_day', 'membership_months'])]
class MemberType extends Model
{
    /** @use HasFactory<MemberTypeFactory> */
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
            'max_loans' => 'integer',
            'loan_days' => 'integer',
            'max_renewals' => 'integer',
            'fine_per_day' => 'decimal:2',
            'membership_months' => 'integer',
        ];
    }

    /**
     * Get the members belonging to this member type.
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }
}
