<?php

namespace App\Console\Commands;

use App\Services\SanctionService;
use Illuminate\Console\Command;

class RunSanctions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:run-sanctions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hitung sanksi keterlambatan bertahap dan akhiri masa suspend';

    /**
     * Execute the console command.
     */
    public function handle(SanctionService $sanctionService): int
    {
        $result = $sanctionService->runDaily();

        $this->info("Sanksi: {$result['warnings']} peringatan baru, {$result['suspensions']} suspend baru, {$result['reactivated']} anggota diaktifkan kembali.");

        return self::SUCCESS;
    }
}
