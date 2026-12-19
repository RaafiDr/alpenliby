<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class RestoreDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:restore-database
                            {file? : Path berkas backup (default: backup terbaru di storage/app/backups)}
                            {--force : Jalankan pemulihan tanpa konfirmasi interaktif}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Uji atau jalankan pemulihan database dari berkas backup';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $fileArg = $this->argument('file');
        $target = is_string($fileArg) && $fileArg !== ''
            ? $fileArg
            : $this->latestBackupFile();

        if ($target === null || ! is_file($target)) {
            $this->error('Berkas backup tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Pulihkan database dari {$target}? Data saat ini akan ditimpa.")) {
            $this->warn('Pemulihan dibatalkan.');

            return self::SUCCESS;
        }

        $connectionName = config('database.default');
        /** @var array<string, mixed> $connection */
        $connection = config("database.connections.{$connectionName}", []);
        $driver = (string) ($connection['driver'] ?? '');

        if ($driver === 'sqlite') {
            $database = (string) ($connection['database'] ?? '');

            if ($database === ':memory:' || $database === '') {
                $this->warn('Database SQLite in-memory tidak mendukung pemulihan berkas langsung.');

                return self::FAILURE;
            }

            DB::disconnect($connectionName);
            File::copy($target, $database);
            DB::reconnect($connectionName);

            return $this->verifyAndFinish($target);
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $arguments = [
                'mysql',
                '--host='.($connection['host'] ?? '127.0.0.1'),
                '--port='.($connection['port'] ?? '3306'),
                '--user='.($connection['username'] ?? ''),
                (string) ($connection['database'] ?? ''),
            ];

            $process = new Process($arguments, null, [
                'MYSQL_PWD' => (string) ($connection['password'] ?? ''),
            ]);
            $process->setInput(File::get($target));
            $process->setTimeout(300);
            $process->run();

            if (! $process->isSuccessful()) {
                $this->error('Pemulihan database gagal: '.trim($process->getErrorOutput()));

                return self::FAILURE;
            }

            return $this->verifyAndFinish($target);
        }

        $this->error("Driver database {$driver} belum didukung untuk pemulihan otomatis.");

        return self::FAILURE;
    }

    /**
     * Locate the newest backup file in storage/app/backups.
     */
    private function latestBackupFile(): ?string
    {
        $directory = storage_path('app/backups');

        if (! is_dir($directory)) {
            return null;
        }

        $files = collect(File::files($directory))
            ->sortByDesc(fn (\SplFileInfo $file): int => $file->getMTime())
            ->values();

        return $files->first()?->getPathname();
    }

    /**
     * Verify database connectivity after restore and log the restore event.
     */
    private function verifyAndFinish(string $target): int
    {
        DB::select('select 1');
        ActivityLog::record('backup.restored', "Pemulihan database dari {$target} berhasil diverifikasi.");
        $this->info("Pemulihan database berhasil dari: {$target}");

        return self::SUCCESS;
    }
}
