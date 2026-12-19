<?php

namespace App\Models;

use App\Enums\ImportType;
use Database\Factories\ImportLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type',
    'file_name',
    'total_rows',
    'success_rows',
    'failed_rows',
    'error_detail',
    'user_id',
    'created_at',
])]
class ImportLog extends Model
{
    /** @use HasFactory<ImportLogFactory> */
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
            'type' => ImportType::class,
            'error_detail' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the staff member who performed the import.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the failed rows recorded for this import.
     *
     * @return array<int, array{row: int, errors: array<int, string>, data: array<string, mixed>}>
     */
    public function failedRows(): array
    {
        return $this->error_detail['failed'] ?? [];
    }
}
