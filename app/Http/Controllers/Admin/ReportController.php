<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LibraryDataExport;
use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    /**
     * Display the selected managerial report with filters and export options.
     */
    public function index(Request $request): View
    {
        $catalog = $this->reportService->catalog();
        $type = $request->string('type', 'peminjaman')->value();

        if (! isset($catalog[$type])) {
            $type = 'peminjaman';
        }

        $report = $this->reportService->build(
            $type,
            $request->input('start_date'),
            $request->input('end_date'),
            $request->string('granularity', 'daily')->value(),
        );

        return view('admin.reports.index', [
            'catalog' => $catalog,
            'report' => $report,
        ]);
    }

    /**
     * Export the selected report as a formatted PDF.
     */
    public function pdf(Request $request, string $type): Response
    {
        $report = $this->reportService->build(
            $type,
            $request->input('start_date'),
            $request->input('end_date'),
            $request->string('granularity', 'daily')->value(),
        );

        $pdf = Pdf::loadView('pdf.report', [
            'report' => $report,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("laporan-{$type}-".now()->format('Ymd').'.pdf');
    }

    /**
     * Export the selected report as an Excel file.
     */
    public function excel(Request $request, string $type): BinaryFileResponse
    {
        $report = $this->reportService->build(
            $type,
            $request->input('start_date'),
            $request->input('end_date'),
            $request->string('granularity', 'daily')->value(),
        );

        return Excel::download(
            new LibraryDataExport($report['headings'], $report['rows'], mb_substr($report['title'], 0, 31)),
            "laporan-{$type}-".now()->format('Ymd-His').'.xlsx',
        );
    }
}
