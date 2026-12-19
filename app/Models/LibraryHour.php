<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['weekday', 'is_closed', 'open_time', 'close_time'])]
class LibraryHour extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'library_hours';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'weekday';

    /**
     * Indicates if the IDs are auto-incrementing.
     */
    public $incrementing = false;

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = false;

    /**
     * Indonesian weekday names keyed by Carbon dayOfWeek (0 = Minggu .. 6 = Sabtu).
     *
     * @var array<int, string>
     */
    public const WEEKDAY_NAMES = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'is_closed' => 'boolean',
        ];
    }

    /**
     * Get the Indonesian day name for this row.
     */
    public function dayName(): string
    {
        return self::WEEKDAY_NAMES[$this->weekday] ?? (string) $this->weekday;
    }
}
