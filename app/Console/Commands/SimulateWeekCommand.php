<?php

namespace App\Console\Commands;

use App\Enums\CopyStatus;
use App\Enums\FineStatus;
use App\Enums\ReturnStatus;
use App\Enums\VisitMethod;
use App\Enums\VisitPurpose;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Member;
use App\Models\User;
use App\Services\LoanService;
use App\Services\RenewalService;
use App\Services\ReservationService;
use App\Services\ReturnService;
use App\Services\SanctionService;
use App\Services\VisitService;
use Database\Seeders\SampleLibraryDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SimulateWeekCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:simulate-week
                            {--force : Izinkan simulasi berjalan di environment non-lokal}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Simulasikan data uji awal dan alur transaksi sirkulasi satu minggu untuk uji paralel';

    public function __construct(
        private readonly LoanService $loanService,
        private readonly RenewalService $renewalService,
        private readonly ReturnService $returnService,
        private readonly ReservationService $reservationService,
        private readonly VisitService $visitService,
        private readonly SanctionService $sanctionService,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('Simulasi ditolak pada environment production tanpa --force.');

            return self::FAILURE;
        }

        Artisan::call('db:seed', [
            '--class' => SampleLibraryDataSeeder::class,
            '--force' => true,
        ]);

        $staff = User::query()->where('email', 'petugas@alpenliby.test')->first()
            ?? User::query()->where('email', 'admin@alpenliby.test')->firstOrFail();

        $members = Member::query()
            ->where('is_group', false)
            ->whereHas('memberType', fn ($q) => $q->where('max_loans', '>=', 3))
            ->orderBy('id')
            ->limit(5)
            ->get();

        $copies = BookCopy::query()
            ->where('status', CopyStatus::Tersedia->value)
            ->whereHas('book.category', fn ($q) => $q->where('is_reference', false))
            ->orderBy('id')
            ->limit(6)
            ->get();

        if ($members->count() < 3 || $copies->count() < 3) {
            $this->error('Data sampel tidak mencukupi untuk menjalankan simulasi.');

            return self::FAILURE;
        }

        $memberA = $members[0];
        $memberB = $members[1];
        $memberC = $members[2];
        $copyOnTime = $copies[0];
        $copyLate = $copies[1];

        // Hari 1: Pinjam 2 buku
        $day1 = today()->subDays(10);
        $loan = $this->loanService->borrow($memberA, [$copyOnTime->id, $copyLate->id], $staff, $day1);
        $itemOnTime = $loan->items->firstWhere('copy_id', $copyOnTime->id);
        $itemLate = $loan->items->firstWhere('copy_id', $copyLate->id);

        // Hari 3: Perpanjang buku pertama & catat kunjungan
        $this->renewalService->renew($itemOnTime, $staff, $day1->copy()->addDays(2));
        $this->visitService->recordMember($memberA, VisitPurpose::Pinjam, VisitMethod::Qr, $staff);

        // Hari 4: Kembalikan buku pertama tepat waktu
        $this->returnService->returnItem($itemOnTime, $staff, ReturnStatus::Kembali, $day1->copy()->addDays(3));

        // Pinjam eksemplar lain dari judul buku kedua oleh anggota C agar semua eksemplar terpinjam, lalu anggota B mereservasinya
        $titleTwoCopies = BookCopy::query()
            ->where('book_id', $copyLate->book_id)
            ->where('id', '!=', $copyLate->id)
            ->where('status', CopyStatus::Tersedia->value)
            ->get();

        if ($titleTwoCopies->isNotEmpty()) {
            $this->loanService->borrow($memberC, $titleTwoCopies->pluck('id')->all(), $staff, $day1);
        }

        $reservation = $this->reservationService->reserve($memberB, $copyLate->book, $staff);

        // Kembalikan buku kedua terlambat (memicu denda + tahan reservasi)
        $returnResult = $this->returnService->returnItem($itemLate, $staff, ReturnStatus::Kembali, today());
        $held = $this->reservationService->holdReturnedCopy($copyLate->fresh(), $itemLate, $staff);

        if ($returnResult['fine'] !== null && $returnResult['fine']->status === FineStatus::BelumBayar) {
            $this->returnService->payFine($returnResult['fine'], $staff, 'Pelunasan simulasi');
        }

        $this->sanctionService->evaluate($memberA, today());

        $this->table(
            ['Metrik Simulasi', 'Hasil'],
            [
                ['Total Judul Buku', (string) Book::query()->count()],
                ['Total Eksemplar Fisik', (string) BookCopy::query()->count()],
                ['Total Anggota', (string) Member::query()->count()],
                ['Reservasi Ditahan', $held ? "#{$held->id} ({$held->status->label()})" : "#{$reservation->id}"],
                ['Denda Terbentuk', $returnResult['fine'] ? 'Rp'.number_format((float) $returnResult['fine']->amount, 0, ',', '.') : 'Rp0'],
            ],
        );

        $this->info('Simulasi sirkulasi 1 minggu selesai tanpa error.');

        return self::SUCCESS;
    }
}
