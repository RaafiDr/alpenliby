<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookRequest;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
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
use Illuminate\View\View;

class BookController extends Controller
{
    public function __construct(
        private readonly CodeGenerator $codeGenerator,
        private readonly MovementLogger $movementLogger,
        private readonly BrandingService $brandingService,
    ) {}

    /**
     * Display a listing of books with copy counts.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $categoryId = $request->integer('category_id');

        $books = Book::query()
            ->with('category')
            ->withCount(['copies', 'availableCopies'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%")
                        ->orWhere('inventory_number', 'like', "%{$search}%");
                });
            })
            ->when($categoryId > 0, function ($query) use ($categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return view('admin.books.index', [
            'books' => $books,
            'categories' => Category::query()->orderBy('name')->get(),
            'search' => $search,
            'selectedCategoryId' => $categoryId,
            'unprintedCopiesCount' => BookCopy::query()->whereNull('label_printed_at')->count(),
        ]);
    }

    /**
     * Show the form for creating a new book.
     */
    public function create(): View
    {
        $year = now()->year;
        $nextSeq = Book::withTrashed()->where('inventory_number', 'like', "%/{$year}")->count() + 1;

        return view('admin.books.create', [
            'categories' => Category::query()->orderBy('name')->get(),
            'shelves' => Shelf::query()->where('is_active', true)->orderBy('code')->get(),
            'suggestedInventoryNumber' => sprintf('%03d/%d', $nextSeq, $year),
        ]);
    }

    /**
     * Store a newly created book and optional initial physical copies.
     */
    public function store(BookRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $initialCopies = (int) ($validated['initial_copies'] ?? 1);
        $shelfId = $validated['shelf_id'] ?? null;
        $shelf = $shelfId !== null ? Shelf::query()->find($shelfId) : null;
        $actor = $request->user();

        $attributes = collect($validated)->except(['initial_copies', 'shelf_id', 'cover', 'remove_cover'])->all();
        if ($request->hasFile('cover')) {
            $attributes['cover_url'] = $request->file('cover')->store('covers', 'public');
        }

        $book = DB::transaction(function () use ($attributes, $initialCopies, $shelf, $actor): Book {
            $book = Book::query()->create($attributes);

            for ($i = 0; $i < $initialCopies; $i++) {
                $copy = BookCopy::query()->create([
                    'book_id' => $book->id,
                    'barcode' => $this->codeGenerator->generateCopyBarcode($book),
                    'qr_token' => $this->codeGenerator->generateQrToken(),
                    'shelf_id' => $shelf?->id,
                ]);

                $this->movementLogger->record($copy, MovementType::Masuk, $actor, $shelf, note: 'Eksemplar awal saat input buku.');
            }

            return $book;
        });

        ActivityLog::record('book.created', "Menambahkan buku \"{$book->title}\" beserta {$initialCopies} eksemplar.");

        return redirect()
            ->route('admin.books.show', $book)
            ->with('status', 'Buku dan eksemplar berhasil ditambahkan.');
    }

    /**
     * Display the book detail, copies, barcode/QR previews, and movement card.
     */
    public function show(Book $book): View
    {
        $book->load([
            'category',
            'copies.shelf',
            'copies.movements' => fn ($query) => $query->with(['fromShelf', 'toShelf', 'user', 'member'])->limit(20),
        ]);

        return view('admin.books.show', [
            'book' => $book,
            'shelves' => Shelf::query()->where('is_active', true)->orderBy('code')->get(),
            'codeGenerator' => $this->codeGenerator,
        ]);
    }

    /**
     * Show the form for editing the specified book.
     */
    public function edit(Book $book): View
    {
        return view('admin.books.edit', [
            'book' => $book,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified book.
     */
    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        $validated = $request->validated();
        $attributes = collect($validated)->except(['initial_copies', 'shelf_id', 'cover', 'remove_cover'])->all();

        if ($request->boolean('remove_cover')) {
            $this->deleteStoredCover($book->cover_url);
            $attributes['cover_url'] = null;
        } elseif ($request->hasFile('cover')) {
            $this->deleteStoredCover($book->cover_url);
            $attributes['cover_url'] = $request->file('cover')->store('covers', 'public');
        } elseif (array_key_exists('cover_url', $attributes) && $attributes['cover_url'] !== $book->cover_url) {
            if (($attributes['cover_url'] ?? '') !== '') {
                $this->deleteStoredCover($book->cover_url);
            } else {
                unset($attributes['cover_url']);
            }
        }

        $book->update($attributes);

        ActivityLog::record('book.updated', "Memperbarui data buku \"{$book->title}\".");

        return redirect()
            ->route('admin.books.show', $book)
            ->with('status', 'Data buku berhasil diperbarui.');
    }

    /**
     * Delete a locally stored cover file from the public disk.
     */
    private function deleteStoredCover(?string $coverPath): void
    {
        $path = trim((string) $coverPath);
        if ($path === '' || str_starts_with($path, 'http')) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    /**
     * Soft-delete the specified book.
     */
    public function destroy(Book $book): RedirectResponse
    {
        $title = $book->title;
        $book->delete();

        ActivityLog::record('book.deleted', "Menghapus buku \"{$title}\" (soft delete).");

        return redirect()
            ->route('admin.books.index')
            ->with('status', 'Buku berhasil dihapus (soft delete).');
    }

    /**
     * Generate batch F4 (215x330mm, 14 labels/sheet) PDF labels for all active copies of a book.
     */
    public function labelsPdf(Book $book): Response
    {
        $copies = $book->copies()->with(['book', 'shelf'])->orderBy('barcode')->get();

        if ($copies->isEmpty()) {
            abort(404, 'Buku belum memiliki eksemplar.');
        }

        $items = $copies->map(function (BookCopy $copy): array {
            $qrUrl = route('public.copy.show', $copy->qr_token);

            return [
                'copy' => $copy,
                'barcodeUri' => $this->codeGenerator->barcodeDataUri($copy->barcode),
                'qrUri' => $this->codeGenerator->qrDataUri($qrUrl, 120),
            ];
        });

        BookCopy::query()
            ->whereIn('id', $copies->pluck('id'))
            ->update(['label_printed_at' => now()]);

        $pdf = Pdf::loadView('pdf.book-labels-f4', [
            'items' => $items,
            'logoUri' => $this->resolveLabelLogoUri(),
        ])->setPaper([0, 0, 609.45, 935.43]);

        return $pdf->stream("label-buku-f4-{$book->id}.pdf");
    }

    /**
     * Generate a multi-label F4 (215x330mm, 14 labels/sheet) PDF for selected books or all unprinted copies.
     */
    public function labelsF4Pdf(Request $request): Response|RedirectResponse
    {
        $validated = $request->validate([
            'scope' => ['nullable', 'in:selected,unprinted'],
            'book_ids' => ['nullable', 'array'],
            'book_ids.*' => ['integer', 'exists:books,id'],
            'download' => ['nullable', 'boolean'],
        ]);

        $scope = $validated['scope'] ?? 'selected';
        $bookIds = array_values(array_unique(array_map('intval', $validated['book_ids'] ?? [])));

        if ($scope === 'selected' && $bookIds === []) {
            return back()->withErrors(['labels' => 'Pilih minimal satu buku terlebih dahulu untuk mencetak label F4.']);
        }

        $copies = BookCopy::query()
            ->with(['book', 'shelf'])
            ->when($scope === 'unprinted', fn ($query) => $query->whereNull('label_printed_at'))
            ->when($scope === 'selected', fn ($query) => $query->whereIn('book_id', $bookIds))
            ->orderBy('book_id')
            ->orderBy('barcode')
            ->limit(280)
            ->get();

        if ($copies->isEmpty()) {
            return back()->withErrors(['labels' => 'Tidak ada eksemplar yang siap dicetak labelnya.']);
        }

        $items = $copies->map(function (BookCopy $copy): array {
            $qrUrl = route('public.copy.show', $copy->qr_token);

            return [
                'copy' => $copy,
                'barcodeUri' => $this->codeGenerator->barcodeDataUri($copy->barcode),
                'qrUri' => $this->codeGenerator->qrDataUri($qrUrl, 120),
            ];
        });

        BookCopy::query()
            ->whereIn('id', $copies->pluck('id'))
            ->update(['label_printed_at' => now()]);

        ActivityLog::record(
            'book.labels_f4_printed',
            "Mencetak {$copies->count()} label buku QR pada kertas F4 (PDF).",
        );

        $pdf = Pdf::loadView('pdf.book-labels-f4', [
            'items' => $items,
            'logoUri' => $this->resolveLabelLogoUri(),
        ])->setPaper([0, 0, 609.45, 935.43]);

        $filename = 'label-buku-f4-'.now()->format('Ymd-His').'.pdf';

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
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
}
