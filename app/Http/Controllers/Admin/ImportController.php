<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ImportType;
use App\Exports\BookRegisterExport;
use App\Exports\LibraryDataExport;
use App\Http\Controllers\Controller;
use App\Models\ImportLog;
use App\Services\BrandingService;
use App\Services\ExportService;
use App\Services\ImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function __construct(
        private readonly ImportService $importService,
        private readonly ExportService $exportService,
        private readonly BrandingService $brandingService,
    ) {}

    /**
     * Show import/export tools and the import history.
     */
    public function index(): View
    {
        return view('admin.imports.index', [
            'types' => array_filter(
                ImportType::cases(),
                fn (ImportType $type): bool => $type !== ImportType::KenaikanKelas,
            ),
            'exportTypes' => $this->exportService->types(),
            'logs' => ImportLog::query()
                ->with('user')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    /**
     * Validate an uploaded file and display a preview before saving.
     */
    public function preview(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(ImportType::class)],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
        ]);

        $type = ImportType::from($validated['type']);

        if ($type === ImportType::KenaikanKelas) {
            return back()->withErrors(['type' => 'Kenaikan kelas diproses dari halaman Kenaikan Kelas.']);
        }

        $file = $request->file('file');
        $fileName = $file->getClientOriginalName();
        $token = (string) Str::uuid();
        $extension = $file->getClientOriginalExtension() ?: 'xlsx';
        $path = Storage::disk('local')->putFileAs('imports', $file, "{$token}.{$extension}");

        $rows = $this->readRows(Storage::disk('local')->path($path));
        $validation = $this->importService->validate($type, $rows);

        session()->put("import_previews.{$token}", [
            'type' => $type->value,
            'file_name' => $fileName,
            'path' => $path,
            'uploaded_at' => now()->toDateTimeString(),
        ]);

        return view('admin.imports.preview', [
            'token' => $token,
            'type' => $type,
            'fileName' => $fileName,
            'validation' => $validation,
            'headings' => $type->headings(),
        ]);
    }

    /**
     * Save all valid rows from the confirmed preview.
     */
    public function commit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $preview = session("import_previews.{$validated['token']}");

        if (! is_array($preview)) {
            return redirect()
                ->route('admin.imports.index')
                ->withErrors(['file' => 'Sesi pratinjau impor sudah kedaluwarsa. Silakan unggah ulang.']);
        }

        $type = ImportType::from($preview['type']);
        $absolutePath = Storage::disk('local')->path($preview['path']);
        $rows = $this->readRows($absolutePath);
        $validation = $this->importService->validate($type, $rows);
        $log = $this->importService->commit($type, $validation, $preview['file_name'], $request->user());

        Storage::disk('local')->delete($preview['path']);
        session()->forget("import_previews.{$validated['token']}");

        return redirect()
            ->route('admin.imports.show', $log)
            ->with('status', "Impor selesai: {$log->success_rows} baris tersimpan, {$log->failed_rows} baris gagal.");
    }

    /**
     * Show one import log with its failed rows.
     */
    public function show(ImportLog $log): View
    {
        return view('admin.imports.show', [
            'log' => $log->load('user'),
        ]);
    }

    /**
     * Download failed rows as a CSV file for correction.
     */
    public function failedRows(ImportLog $log): StreamedResponse
    {
        $failed = $log->failedRows();

        return response()->streamDownload(function () use ($failed): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['baris', 'kesalahan', 'data']);

            foreach ($failed as $row) {
                fputcsv($handle, [
                    $row['row'] ?? '',
                    implode('; ', $row['errors'] ?? []),
                    json_encode($row['data'] ?? [], JSON_UNESCAPED_UNICODE),
                ]);
            }

            fclose($handle);
        }, "impor-gagal-{$log->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Download an Excel template for an import type.
     */
    public function template(string $type): BinaryFileResponse
    {
        $importType = ImportType::tryFrom($type);

        if ($importType === null || $importType->headings() === []) {
            abort(404, 'Template impor tidak tersedia.');
        }

        if ($importType === ImportType::Buku) {
            $branding = $this->brandingService->get();
            $institutionName = trim((string) ($branding['subtitle'] ?: $branding['name']));
            $sampleRows = collect([
                [
                    1,
                    '001/'.now()->year,
                    now()->locale('id')->translatedFormat('l, d F Y'),
                    'Bintang',
                    'Tere Liye',
                    'Jakarta',
                    'Sabak Grip Nusantara',
                    2025,
                    '9786239726294',
                    1,
                    'Pembelian',
                    105000,
                    now()->locale('id')->translatedFormat('F'),
                    '813',
                    'Novel',
                ],
            ]);

            return Excel::download(
                new BookRegisterExport($sampleRows, $institutionName, now()->year),
                'template-buku-induk.xlsx',
            );
        }

        return Excel::download(
            new LibraryDataExport($importType->headings(), collect(), 'Template'),
            "template-{$importType->value}.xlsx",
        );
    }

    /**
     * Read the first worksheet into heading-keyed associative rows, supporting multi-row title headers (e.g. Buku Induk).
     *
     * @return array<int, array<string, mixed>>
     */
    private function readRows(string $path): array
    {
        $sheet = Excel::toCollection(null, $path)->first();

        if ($sheet === null || $sheet->isEmpty()) {
            return [];
        }

        $allRows = $sheet->values();
        $headerRowIndex = $this->detectHeaderRowIndex($allRows);
        $headingRow = $allRows->get($headerRowIndex, []);
        $headings = collect($headingRow)
            ->map(fn (mixed $heading): string => trim((string) $heading))
            ->all();

        $rows = [];

        foreach ($allRows->slice($headerRowIndex + 1) as $rowIndex => $row) {
            $values = $row instanceof Collection ? $row->all() : (array) $row;
            $mapped = ['_row' => $rowIndex + 1];

            foreach ($headings as $columnIndex => $heading) {
                if ($heading === '') {
                    continue;
                }

                $mapped[$heading] = $values[$columnIndex] ?? null;
            }

            if (collect($mapped)->except('_row')->filter(fn (mixed $value): bool => $value !== null && trim((string) $value) !== '')->isEmpty()) {
                continue;
            }

            $rows[] = $mapped;
        }

        return $rows;
    }

    /**
     * Locate the header row index within the first 10 rows of a worksheet.
     *
     * @param  Collection<int, mixed>  $allRows
     */
    private function detectHeaderRowIndex(Collection $allRows): int
    {
        $knownKeys = [
            'judul_buku', 'judul', 'no_induk', 'pengarang', 'penerbit', 'isbn', 'no_klasifikasi',
            'nama', 'jenis_anggota', 'tanggal', 'kode_anggota', 'barcode',
        ];

        foreach ($allRows->take(10) as $index => $row) {
            $values = $row instanceof Collection ? $row->all() : (array) $row;
            $matches = 0;

            foreach ($values as $cell) {
                $key = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(trim((string) $cell))), '_');
                if (in_array($key, $knownKeys, true)) {
                    $matches++;
                }
            }

            if ($matches >= 2) {
                return (int) $index;
            }
        }

        return 0;
    }
}
