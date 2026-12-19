<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(TestCase::class);

test('database backup and restore commands complete a full round-trip on sqlite file', function (): void {
    $originalDefault = config('database.default');
    $tempDb = realpath(storage_path('framework')).DIRECTORY_SEPARATOR.'testing-backup-roundtrip.sqlite';
    $backupDir = storage_path('app/backups');
    $beforeBackups = is_dir($backupDir) ? collect(File::files($backupDir))->map->getFilename()->all() : [];

    File::delete($tempDb);
    file_put_contents($tempDb, '');

    Config::set('database.default', 'sqlite_roundtrip');
    Config::set('database.connections.sqlite_roundtrip', [
        'driver' => 'sqlite',
        'database' => $tempDb,
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]);
    DB::purge('sqlite_roundtrip');

    $backupFile = null;

    try {
        $this->artisan('migrate', ['--database' => 'sqlite_roundtrip', '--force' => true])->assertSuccessful();

        DB::connection('sqlite_roundtrip')->table('library_settings')->insert([
            'key_name' => 'roundtrip_marker',
            'value' => 'utuh',
        ]);

        $this->artisan('library:backup-database')->assertSuccessful();

        $afterBackups = collect(File::files($backupDir))
            ->map->getFilename()
            ->diff($beforeBackups)
            ->values();

        expect($afterBackups)->not->toBeEmpty();
        $backupFile = "{$backupDir}/{$afterBackups->last()}";

        DB::connection('sqlite_roundtrip')->table('library_settings')->where('key_name', 'roundtrip_marker')->delete();
        expect(DB::connection('sqlite_roundtrip')->table('library_settings')->where('key_name', 'roundtrip_marker')->exists())->toBeFalse();

        $this->artisan('library:restore-database', ['file' => $backupFile, '--force' => true])->assertSuccessful();

        expect(DB::connection('sqlite_roundtrip')->table('library_settings')->where('key_name', 'roundtrip_marker')->value('value'))
            ->toBe('utuh');
    } finally {
        DB::purge('sqlite_roundtrip');
        Config::set('database.default', $originalDefault);
        File::delete($tempDb);

        if ($backupFile !== null && is_file($backupFile)) {
            File::delete($backupFile);
        }
    }
});
