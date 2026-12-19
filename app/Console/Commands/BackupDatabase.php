<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:backup-database';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cadangkan database harian ke folder storage/app/backups';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connectionName = config('database.default');
        /** @var array<string, mixed> $connection */
        $connection = config("database.connections.{$connectionName}", []);
        $driver = (string) ($connection['driver'] ?? '');
        $timestamp = now()->format('Ymd-His');
        $directory = storage_path('app/backups');

        File::ensureDirectoryExists($directory);

        if ($driver === 'sqlite') {
            $database = (string) ($connection['database'] ?? '');

            if ($database === ':memory:' || ! is_file($database)) {
                $this->warn('Database SQLite in-memory atau tidak ditemukan; backup dilewati.');

                return self::SUCCESS;
            }

            $target = "{$directory}/backup-{$timestamp}.sqlite";
            File::copy($database, $target);

            return $this->completed($target);
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $target = "{$directory}/backup-{$timestamp}.sql";

            $arguments = [
                'mysqldump',
                '--single-transaction',
                '--quick',
                '--host='.($connection['host'] ?? '127.0.0.1'),
                '--port='.($connection['port'] ?? '3306'),
                '--user='.($connection['username'] ?? ''),
                (string) ($connection['database'] ?? ''),
            ];

            $process = new Process($arguments, null, [
                'MYSQL_PWD' => (string) ($connection['password'] ?? ''),
            ]);
            $process->setTimeout(300);
            $process->run();

            if (! $process->isSuccessful()) {
                $this->error('Backup database gagal: '.trim($process->getErrorOutput()));

                return self::FAILURE;
            }

            File::put($target, $process->getOutput());

            return $this->completed($target);
        }

        $this->warn("Driver database {$driver} belum didukung untuk backup otomatis.");

        return self::SUCCESS;
    }

    /**
     * Record and report a completed backup.
     */
    private function completed(string $target): int
    {
        ActivityLog::record('backup.completed', "Backup database disimpan di {$target}.");

        $this->info("Backup database berhasil: {$target}");

        return self::SUCCESS;
    }
}
