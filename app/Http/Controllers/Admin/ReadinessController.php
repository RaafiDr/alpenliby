<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReadinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReadinessController extends Controller
{
    public function __construct(
        private readonly ReadinessService $readinessService,
    ) {}

    /**
     * Display the Go-Live readiness checklist, backup list, and deploy commands.
     */
    public function index(): View
    {
        return view('admin.readiness.index', [
            'evaluation' => $this->readinessService->evaluate(false),
            'productionEvaluation' => $this->readinessService->evaluate(true),
        ]);
    }

    /**
     * Trigger an on-demand database backup.
     */
    public function backup(): RedirectResponse
    {
        $exitCode = Artisan::call('library:backup-database');
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            return back()->withErrors(['backup' => $output !== '' ? $output : 'Backup database gagal dijalankan.']);
        }

        return back()->with('status', $output !== '' ? $output : 'Backup database berhasil dibuat.');
    }

    /**
     * Download a backup file safely from storage/app/backups.
     */
    public function downloadBackup(string $filename): BinaryFileResponse
    {
        if (basename($filename) !== $filename) {
            abort(404);
        }

        $path = storage_path("app/backups/{$filename}");

        if (! is_file($path)) {
            abort(404, 'Berkas backup tidak ditemukan.');
        }

        return response()->download($path);
    }
}
