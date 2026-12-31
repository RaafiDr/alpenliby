<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BookRegisterExport;
use App\Exports\LibraryDataExport;
use App\Http\Controllers\Controller;
use App\Services\BrandingService;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    public function __construct(
        private readonly ExportService $exportService,
        private readonly BrandingService $brandingService,
    ) {}

    /**
     * Show the available Excel/CSV exports.
     */
    public function index(): View
    {
        return view('admin.exports.index', [
            'types' => $this->exportService->types(),
        ]);
    }

    /**
     * Download one dataset as Excel or CSV.
     */
    public function download(Request $request, string $type): BinaryFileResponse
    {
        $types = $this->exportService->types();

        if (! array_key_exists($type, $types)) {
            abort(404, 'Jenis ekspor tidak dikenal.');
        }

        $format = $request->string('format', 'xlsx')->value();
        $writerType = $format === 'csv' ? ExcelWriter::CSV : ExcelWriter::XLSX;
        $payload = $this->exportService->build($type);
        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $filename = $type.'-'.now()->format('Ymd-His').'.'.$extension;

        if ($type === 'books' && $format !== 'csv') {
            $branding = $this->brandingService->get();
            $institutionName = trim((string) ($branding['subtitle'] ?: $branding['name']));

            return Excel::download(
                new BookRegisterExport($payload['rows'], $institutionName, now()->year),
                'buku-induk-'.now()->format('Ymd-His').'.xlsx',
                ExcelWriter::XLSX,
            );
        }

        return Excel::download(
            new LibraryDataExport($payload['headings'], $payload['rows'], $payload['title']),
            $filename,
            $writerType,
        );
    }
}
