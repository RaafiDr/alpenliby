<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

#[Fillable(['user_id', 'action', 'detail', 'created_at'])]
class ActivityLog extends Model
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
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the user who performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an audit log entry.
     */
    public static function record(string $action, ?string $detail = null, ?int $userId = null): self
    {
        return static::query()->create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'detail' => $detail,
            'created_at' => now(),
        ]);
    }
}
