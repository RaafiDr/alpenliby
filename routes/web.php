<?php

use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BookCopyController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\FineController;
use App\Http\Controllers\Admin\GroupLoanController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\LibraryHourController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MemberTypeController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\PurchaseRequestController;
use App\Http\Controllers\Admin\ReadinessController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\SanctionController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShelfController;
use App\Http\Controllers\Admin\StocktakeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VisitController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\VisitKioskController;
use App\Models\Book;
use App\Models\Member;
use App\Services\BrandingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

Route::get('/', [PublicCatalogController::class, 'index'])->name('home');
Route::view('/offline', 'offline')->name('offline');
Route::get('/kunjungan', [VisitKioskController::class, 'index'])->name('kiosk.visits.index');
Route::get('/kunjungan/cari-anggota', [VisitKioskController::class, 'searchMembers'])->middleware('throttle:120,1')->name('kiosk.visits.search');
Route::post('/kunjungan', [VisitKioskController::class, 'store'])->middleware('throttle:60,1')->name('kiosk.visits.store');
Route::post('/kunjungan/tamu', [VisitKioskController::class, 'storeGuest'])->middleware('throttle:60,1')->name('kiosk.visits.guest');
Route::get('/branding/logo', function (BrandingService $brandingService): StreamedResponse {
    $path = $brandingService->get()['logo_path'];

    if ($path === '' || ! Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return Storage::disk('public')->response($path);
})->name('branding.logo');
Route::get('/c/{qr_token}', [PublicCatalogController::class, 'showCopy'])->name('public.copy.show');
Route::get('/m/{qr_token}', [PublicCatalogController::class, 'showMember'])->name('public.member.show');
Route::get('/books/{book}/cover', function (Book $book): StreamedResponse {
    $path = trim((string) $book->cover_url);
    if ($path === '' || str_starts_with($path, 'http') || ! Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return Storage::disk('public')->response($path);
})->name('books.cover');
Route::get('/members/{member}/photo', function (Request $request, Member $member): StreamedResponse {
    $user = $request->user();
    if ($user === null || (! $user->isStaff() && $member->user_id !== $user->id)) {
        abort(403);
    }

    $path = trim((string) $member->photo_url);
    if ($path === '' || ! Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return Storage::disk('public')->response($path);
})->middleware(['auth', 'role:admin,petugas,anggota'])->name('members.photo');

Route::get('/dashboard', function (Request $request): RedirectResponse {
    if ($request->user()?->isStaff()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('portal.dashboard');
})->middleware(['auth', 'role:admin,petugas,anggota'])->name('dashboard');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin,petugas'])
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('api/lookup', LookupController::class)->name('api.lookup');
        Route::get('lookup', [LookupController::class, 'show'])->name('lookup.index');

        Route::resource('member-types', MemberTypeController::class)->except(['show']);
        Route::post('members/cards-f4-pdf', [MemberController::class, 'cardsF4Pdf'])->name('members.cards-f4-pdf');
        Route::resource('members', MemberController::class);
        Route::post('members/{member}/rotate-qr', [MemberController::class, 'rotateQr'])->name('members.rotate-qr');
        Route::get('members/{member}/card-pdf', [MemberController::class, 'cardPdf'])->name('members.card-pdf');

        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('shelves', ShelfController::class)->except(['show']);
        Route::post('books/labels-f4-pdf', [BookController::class, 'labelsF4Pdf'])->name('books.labels-f4-pdf');
        Route::resource('books', BookController::class);
        Route::get('books/{book}/labels-pdf', [BookController::class, 'labelsPdf'])->name('books.labels-pdf');

        Route::post('books/{book}/copies', [BookCopyController::class, 'store'])->name('books.copies.store');
        Route::post('copies/{copy}/move', [BookCopyController::class, 'move'])->name('copies.move');
        Route::post('copies/{copy}/rotate-qr', [BookCopyController::class, 'rotateQr'])->name('copies.rotate-qr');
        Route::get('copies/{copy}/label-pdf', [BookCopyController::class, 'labelPdf'])->name('copies.label-pdf');
        Route::delete('copies/{copy}', [BookCopyController::class, 'destroy'])->name('copies.destroy');

        Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
        Route::get('loans/create', [LoanController::class, 'create'])->name('loans.create');
        Route::post('loans', [LoanController::class, 'store'])->name('loans.store');
        Route::get('loans/{loan}', [LoanController::class, 'show'])->name('loans.show');
        Route::post('loans/items/{item}/renew', [LoanController::class, 'renew'])->name('loans.items.renew');
        Route::post('loans/items/{item}/remind-whatsapp', [LoanController::class, 'sendWhatsappReminder'])->name('loans.items.remind-whatsapp');
        Route::get('loans/{loan}/receipt-pdf', [LoanController::class, 'receiptPdf'])->name('loans.receipt-pdf');

        Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::post('reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::post('reservations/{reservation}/pickup', [ReservationController::class, 'pickup'])->name('reservations.pickup');
        Route::post('reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
        Route::post('reservations/{reservation}/expire', [ReservationController::class, 'expire'])->name('reservations.expire');

        Route::get('sanctions', [SanctionController::class, 'index'])->name('sanctions.index');
        Route::post('sanctions/{sanction}/revoke', [SanctionController::class, 'revoke'])->name('sanctions.revoke');

        Route::get('returns/create', [ReturnController::class, 'create'])->name('returns.create');
        Route::post('returns', [ReturnController::class, 'store'])->name('returns.store');

        Route::get('fines', [FineController::class, 'index'])->name('fines.index');
        Route::post('fines/{fine}/pay', [FineController::class, 'pay'])->name('fines.pay');
        Route::post('fines/{fine}/waive', [FineController::class, 'waive'])->name('fines.waive');

        Route::get('visits', [VisitController::class, 'index'])->name('visits.index');
        Route::post('visits', [VisitController::class, 'store'])->name('visits.store');
        Route::post('visits/guest', [VisitController::class, 'storeGuest'])->name('visits.guest');

        Route::get('purchase-requests', [PurchaseRequestController::class, 'index'])->name('purchase-requests.index');
        Route::get('purchase-requests/create', [PurchaseRequestController::class, 'create'])->name('purchase-requests.create');
        Route::post('purchase-requests', [PurchaseRequestController::class, 'store'])->name('purchase-requests.store');
        Route::post('purchase-requests/{purchaseRequest}/transition', [PurchaseRequestController::class, 'transition'])->name('purchase-requests.transition');

        Route::get('group-loans', [GroupLoanController::class, 'index'])->name('group-loans.index');
        Route::get('group-loans/create', [GroupLoanController::class, 'create'])->name('group-loans.create');
        Route::post('group-loans', [GroupLoanController::class, 'store'])->name('group-loans.store');

        Route::get('stocktake', [StocktakeController::class, 'index'])->name('stocktake.index');
        Route::post('stocktake', [StocktakeController::class, 'process'])->name('stocktake.process');

        Route::get('imports', [ImportController::class, 'index'])->name('imports.index');
        Route::post('imports/preview', [ImportController::class, 'preview'])->name('imports.preview');
        Route::post('imports/commit', [ImportController::class, 'commit'])->name('imports.commit');
        Route::get('imports/template/{type}', [ImportController::class, 'template'])->name('imports.template');
        Route::get('imports/{log}', [ImportController::class, 'show'])->name('imports.show');
        Route::get('imports/{log}/failed', [ImportController::class, 'failedRows'])->name('imports.failed');

        Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
        Route::get('exports/{type}', [ExportController::class, 'download'])->name('exports.download');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{type}/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('reports/{type}/excel', [ReportController::class, 'excel'])->name('reports.excel');

        Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index');
        Route::post('promotions', [PromotionController::class, 'store'])->name('promotions.store');
        Route::post('promotions/{activityLog}/undo', [PromotionController::class, 'undo'])->name('promotions.undo');

        Route::middleware('role:admin')->group(function (): void {
            Route::resource('users', UserController::class)->except(['show']);
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::get('hours', [LibraryHourController::class, 'edit'])->name('hours.edit');
            Route::put('hours', [LibraryHourController::class, 'update'])->name('hours.update');
            Route::get('holidays', [HolidayController::class, 'index'])->name('holidays.index');
            Route::post('holidays/preview', [HolidayController::class, 'preview'])->name('holidays.preview');
            Route::post('holidays', [HolidayController::class, 'store'])->name('holidays.store');
            Route::delete('holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');

            Route::get('readiness', [ReadinessController::class, 'index'])->name('readiness.index');
            Route::post('readiness/backup', [ReadinessController::class, 'backup'])->name('readiness.backup');
            Route::get('readiness/backup/{filename}', [ReadinessController::class, 'downloadBackup'])->name('readiness.download');
        });
    });

Route::prefix('portal')
    ->name('portal.')
    ->middleware(['auth', 'role:anggota'])
    ->group(function (): void {
        Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/catalog', [PortalController::class, 'catalog'])->name('catalog');
        Route::get('/loans', [PortalController::class, 'loans'])->name('loans');
        Route::post('/loans/{loanItem}/renew', [PortalController::class, 'renewLoan'])->name('loans.renew');
        Route::get('/reservations', [PortalController::class, 'reservations'])->name('reservations');
        Route::post('/books/{book}/reserve', [PortalController::class, 'storeReservation'])->name('reservations.store');
        Route::post('/reservations/{reservation}/cancel', [PortalController::class, 'cancelReservation'])->name('reservations.cancel');
        Route::get('/card', [PortalController::class, 'card'])->name('card');
        Route::get('/purchase-requests', [PortalController::class, 'purchaseRequests'])->name('purchase-requests');
        Route::post('/purchase-requests', [PortalController::class, 'storePurchaseRequest'])->name('purchase-requests.store');
    });

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
