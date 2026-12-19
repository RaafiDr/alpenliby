<?php

namespace App\Console\Commands;

use App\Services\ReadinessService;
use Illuminate\Console\Command;

class PreflightCheckCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:preflight
                            {--production : Wajibkan mode produksi (APP_ENV=production, APP_DEBUG=false, HTTPS)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Periksa kesiapan lingkungan, database, PWA, dan konfigurasi sebelum Go-Live';

    public function __construct(
        private readonly ReadinessService $readinessService,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $strict = (bool) $this->option('production');
        $result = $this->readinessService->evaluate($strict);

        $rows = collect($result['checks'])->map(fn (array $check): array => [
            $check['ok'] ? 'PASS' : ($check['critical'] ? 'FAIL' : 'WARN'),
            $check['label'],
            $check['detail'],
        ])->all();

        $this->table(['Status', 'Pemeriksaan', 'Detail'], $rows);

        if (! $result['passed']) {
            $this->error('Preflight gagal pada pemeriksaan kritis. Perbaiki poin FAIL sebelum Go-Live.');

            return self::FAILURE;
        }

        $this->info('Semua pemeriksaan kritis lulus. Sistem siap digunakan.');

        return self::SUCCESS;
    }
}
