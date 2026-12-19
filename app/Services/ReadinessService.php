<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\LibraryHour;
use App\Models\LibrarySetting;
use App\Models\MemberType;
use App\Models\User;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class ReadinessService
{
    /**
     * Evaluate application readiness checks for staging/parallel or production Go-Live.
     *
     * @return array{
     *     checks: array<int, array{key: string, label: string, ok: bool, detail: string, critical: bool}>,
     *     passed: bool,
     *     backups: array<int, array{name: string, size_kb: float, modified_at: string}>
     * }
     */
    public function evaluate(bool $strictProduction = false): array
    {
        $checks = [
            $this->checkAppKey(),
            $this->checkTimezoneAndLocale(),
            $this->checkDatabaseAndMigrations(),
            $this->checkBaselineData(),
            $this->checkPwaBuild($strictProduction),
            $this->checkBackupDirectory(),
            $this->checkProductionSecurity($strictProduction),
        ];

        $passed = collect($checks)
            ->filter(fn (array $check): bool => $check['critical'])
            ->every(fn (array $check): bool => $check['ok']);

        return [
            'checks' => $checks,
            'passed' => $passed,
            'backups' => $this->listBackups(),
        ];
    }

    /**
     * List existing backup files sorted newest first.
     *
     * @return array<int, array{name: string, size_kb: float, modified_at: string}>
     */
    public function listBackups(): array
    {
        $directory = storage_path('app/backups');

        if (! is_dir($directory)) {
            return [];
        }

        return collect(File::files($directory))
            ->sortByDesc(fn (\SplFileInfo $file): int => $file->getMTime())
            ->map(fn (\SplFileInfo $file): array => [
                'name' => $file->getFilename(),
                'size_kb' => round($file->getSize() / 1024, 2),
                'modified_at' => Carbon::createFromTimestamp($file->getMTime())->format('d/m/Y H:i:s'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{key: string, label: string, ok: bool, detail: string, critical: bool}
     */
    private function checkAppKey(): array
    {
        $hasKey = ! empty(config('app.key'));

        return [
            'key' => 'app_key',
            'label' => 'Kunci Enkripsi (APP_KEY)',
            'ok' => $hasKey,
            'detail' => $hasKey ? 'Terpasang' : 'APP_KEY kosong — jalankan php artisan key:generate',
            'critical' => true,
        ];
    }

    /**
     * @return array{key: string, label: string, ok: bool, detail: string, critical: bool}
     */
    private function checkTimezoneAndLocale(): array
    {
        $tz = (string) config('app.timezone');
        $locale = (string) config('app.locale');
        $ok = $tz === 'Asia/Jakarta' && $locale === 'id';

        return [
            'key' => 'timezone_locale',
            'label' => 'Zona Waktu & Bahasa',
            'ok' => $ok,
            'detail' => "Timezone: {$tz}, Locale: {$locale}",
            'critical' => true,
        ];
    }

    /**
     * @return array{key: string, label: string, ok: bool, detail: string, critical: bool}
     */
    private function checkDatabaseAndMigrations(): array
    {
        try {
            DB::connection()->getPdo();

            /** @var Migrator $migrator */
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles([database_path('migrations')]);
            $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
            $pending = array_diff(array_keys($files), $ran);

            $ok = $pending === [];

            return [
                'key' => 'database_migrations',
                'label' => 'Koneksi Database & Migrasi',
                'ok' => $ok,
                'detail' => $ok
                    ? 'Seluruh '.count($ran).' migrasi sudah berjalan.'
                    : count($pending).' migrasi masih tertunda (jalankan php artisan migrate).',
                'critical' => true,
            ];
        } catch (Throwable $exception) {
            return [
                'key' => 'database_migrations',
                'label' => 'Koneksi Database & Migrasi',
                'ok' => false,
                'detail' => 'Gagal terhubung ke database: '.$exception->getMessage(),
                'critical' => true,
            ];
        }
    }

    /**
     * @return array{key: string, label: string, ok: bool, detail: string, critical: bool}
     */
    private function checkBaselineData(): array
    {
        try {
            $settingsCount = LibrarySetting::query()->count();
            $hoursCount = LibraryHour::query()->count();
            $memberTypesCount = MemberType::query()->count();
            $adminCount = User::query()
                ->where('role', Role::Admin->value)
                ->where('is_active', true)
                ->count();

            $ok = $settingsCount > 0 && $hoursCount === 7 && $memberTypesCount > 0 && $adminCount > 0;

            return [
                'key' => 'baseline_data',
                'label' => 'Data Dasar & Admin',
                'ok' => $ok,
                'detail' => "Settings: {$settingsCount}, Jam: {$hoursCount}/7, Jenis Anggota: {$memberTypesCount}, Admin Aktif: {$adminCount}",
                'critical' => true,
            ];
        } catch (Throwable $exception) {
            return [
                'key' => 'baseline_data',
                'label' => 'Data Dasar & Admin',
                'ok' => false,
                'detail' => 'Gagal memeriksa data dasar: '.$exception->getMessage(),
                'critical' => true,
            ];
        }
    }

    /**
     * @return array{key: string, label: string, ok: bool, detail: string, critical: bool}
     */
    private function checkPwaBuild(bool $strictProduction): array
    {
        $hasVite = is_file(public_path('build/manifest.json'));
        $hasManifest = is_file(public_path('manifest.webmanifest'));
        $hasSw = is_file(public_path('sw.js'));
        $ok = $hasVite && $hasManifest && $hasSw;

        return [
            'key' => 'pwa_assets',
            'label' => 'Build Frontend & PWA',
            'ok' => $ok,
            'detail' => $ok
                ? 'Vite manifest, webmanifest, dan service worker (sw.js) siap.'
                : 'Sebagian aset belum dibangun — jalankan npm run build.',
            'critical' => $strictProduction,
        ];
    }

    /**
     * @return array{key: string, label: string, ok: bool, detail: string, critical: bool}
     */
    private function checkBackupDirectory(): array
    {
        $directory = storage_path('app/backups');
        File::ensureDirectoryExists($directory);
        $writable = is_dir($directory) && is_writable($directory);
        $backupsCount = count($this->listBackups());

        return [
            'key' => 'backup_directory',
            'label' => 'Direktori Backup Database',
            'ok' => $writable,
            'detail' => $writable
                ? "Siap ({$backupsCount} berkas backup tersimpan di storage/app/backups)."
                : 'storage/app/backups tidak dapat ditulisi.',
            'critical' => true,
        ];
    }

    /**
     * @return array{key: string, label: string, ok: bool, detail: string, critical: bool}
     */
    private function checkProductionSecurity(bool $strictProduction): array
    {
        $env = (string) config('app.env');
        $debug = (bool) config('app.debug');
        $url = (string) config('app.url');
        $https = str_starts_with($url, 'https://');

        $ok = $env === 'production' && ! $debug && $https;

        return [
            'key' => 'production_security',
            'label' => 'Konfigurasi Produksi & HTTPS',
            'ok' => $ok,
            'detail' => "APP_ENV={$env}, APP_DEBUG=".($debug ? 'true' : 'false').", APP_URL={$url}",
            'critical' => $strictProduction,
        ];
    }
}
