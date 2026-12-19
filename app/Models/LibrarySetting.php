<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key_name', 'value'])]
class LibrarySetting extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'library_settings';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'key_name';

    /**
     * Indicates if the IDs are auto-incrementing.
     */
    public $incrementing = false;

    /**
     * The data type of the primary key ID.
     */
    protected $keyType = 'string';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = false;

    /**
     * Retrieve a setting value by key, falling back to config defaults.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $setting = static::query()->find($key);

        if ($setting !== null) {
            return $setting->value;
        }

        return $default ?? config("library.defaults.{$key}") ?? config("library.branding.{$key}");
    }

    /**
     * Persist a setting value by key.
     */
    public static function setValue(string $key, string $value): void
    {
        static::query()->updateOrCreate(
            ['key_name' => $key],
            ['value' => $value],
        );
    }

    /**
     * Get all configured settings merged over default configuration values.
     *
     * @return array<string, string>
     */
    public static function allWithDefaults(): array
    {
        /** @var array<string, string> $defaults */
        $defaults = array_merge(
            config('library.defaults', []),
            config('library.branding', []),
        );
        $stored = static::query()->pluck('value', 'key_name')->all();

        return array_merge($defaults, $stored);
    }
}
