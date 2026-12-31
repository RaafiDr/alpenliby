<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookMovementRequest;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Shelf;
use App\Services\BrandingService;
use App\Services\CodeGenerator;
use App\Services\MovementLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BookCopyController extends Controller
{
    public function __construct(
        private readonly CodeGenerator $codeGenerator,
        private readonly MovementLogger $movementLogger,
        private readonly BrandingService $brandingService,
    ) {}

    /**
     * Add one or more physical copies to an existing book.
     */
    public function store(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'shelf_id' => ['nullable', 'integer', 'exists:shelves,id'],
        ]);

        $quantity = (int) $validated['quantity'];
        $shelf = isset($validated['shelf_id']) ? Shelf::query()->find($validated['shelf_id']) : null;
        $actor = $request->user();

        DB::transaction(function () use ($book, $quantity, $shelf, $actor): void {
            for ($i = 0; $i < $quantity; $i++) {
                $copy = BookCopy::query()->create([
                    'book_id' => $book->id,
                    'barcode' => $this->codeGenerator->generateCopyBarcode($book),
                    'qr_token' => $this->codeGenerator->generateQrToken(),
                    'shelf_id' => $shelf?->id,
                ]);

                $this->movementLogger->record($copy, MovementType::Masuk, $actor, $shelf, note: 'Penambahan eksemplar.');
            }
        });

        ActivityLog::record('copy.created', "Menambahkan {$quantity} eksemplar untuk buku \"{$book->title}\".");

        return redirect()
            ->route('admin.books.show', $book)
            ->with('status', "{$quantity} eksemplar baru berhasil ditambahkan.");
    }

    /**
     * Record a shelf move, repair, lost, found, or removal movement for a copy.
     */
    public function move(BookMovementRequest $request, BookCopy $copy): RedirectResponse
    {
        $type = MovementType::from($request->validated('movement_type'));
        $toShelfId = $request->validated('to_shelf_id');
        $toShelf = $toShelfId !== null ? Shelf::query()->find($toShelfId) : null;

        $this->movementLogger->record(
            $copy,
            $type,
            $request->user(),
            $toShelf,
            note: $request->validated('note'),
        );

        if ($type === MovementType::Dihapus) {
            $copy->delete();
        }

        ActivityLog::record('copy.moved', "Mencatat pergerakan {$type->value} untuk eksemplar {$copy->barcode}.");

        return back()->with('status', "Pergerakan \"{$type->label()}\" berhasil dicatat.");
    }

    /**
     * Rotate QR token for a copy without changing its barcode.
     */
    public function rotateQr(BookCopy $copy): RedirectResponse
    {
        $copy->update([
            'qr_token' => $this->codeGenerator->generateQrToken(),
        ]);

        ActivityLog::record('copy.qr_rotated', "Mengganti QR token eksemplar {$copy->barcode}.");

        return back()->with('status', "QR token eksemplar {$copy->barcode} berhasil diganti.");
    }

    /**
     * Generate a 75x38mm PDF spine & barcode label for a single physical copy.
     */
    public function labelPdf(BookCopy $copy): Response
    {
        $copy->load(['book', 'shelf']);
        $qrUrl = route('public.copy.show', $copy->qr_token);

        $copy->update(['label_printed_at' => now()]);

        $pdf = Pdf::loadView('pdf.book-labels', [
            'items' => [
                [
                    'copy' => $copy,
                    'barcodeUri' => $this->codeGenerator->barcodeDataUri($copy->barcode),
                    'qrUri' => $this->codeGenerator->qrDataUri($qrUrl, 75),
                ],
            ],
            'logoUri' => $this->resolveLabelLogoUri(),
        ])->setPaper([0, 0, 212.6, 107.72]);

        return $pdf->stream("label-{$copy->barcode}.pdf");
    }

    /**
     * Resolve a base64 data URI for the library/school logo embedded on PDF book labels.
     */
    private function resolveLabelLogoUri(): ?string
    {
        $logoPath = trim((string) ($this->brandingService->get()['logo_path'] ?? ''));

        if ($logoPath !== '' && Storage::disk('public')->exists($logoPath)) {
            $contents = Storage::disk('public')->get($logoPath);
            if ($contents !== null && $contents !== '') {
                $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'svg' => 'image/svg+xml',
                    default => 'image/png',
                };

                return 'data:'.$mime.';base64,'.base64_encode($contents);
            }
        }

        $fallbackPath = public_path('images/logo-alazhar.png');
        if (is_file($fallbackPath)) {
            return 'data:image/png;base64,'.base64_encode((string) file_get_contents($fallbackPath));
        }

        return null;
    }

    /**
     * Soft-delete a copy and record a removal movement.
     */
    public function destroy(Request $request, BookCopy $copy): RedirectResponse
    {
        $this->movementLogger->record($copy, MovementType::Dihapus, $request->user(), note: 'Eksemplar dihapus dari koleksi.');
        $copy->delete();

        ActivityLog::record('copy.deleted', "Menghapus eksemplar {$copy->barcode} (soft delete).");

        return back()->with('status', "Eksemplar {$copy->barcode} berhasil dihapus dari koleksi.");
    }
}
