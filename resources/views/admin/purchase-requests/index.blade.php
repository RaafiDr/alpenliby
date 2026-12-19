<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Usulan Pengadaan Buku</h1>
    </x-slot>

    @if (session('warning'))
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ session('warning') }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form method="GET" action="{{ route('admin.purchase-requests.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="status" class="rounded-lg border-slate-300 text-sm">
                    <option value="open" @selected($selectedStatus === 'open')>Usulan Terbuka</option>
                    <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($selectedStatus === $statusOption->value)>{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
                <x-text-input name="search" type="text" class="text-sm" :value="$search" placeholder="Cari judul / ISBN / anggota" />
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>
            <a href="{{ route('admin.purchase-requests.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                + Usulan Baru
            </a>
        </div>

        <div class="space-y-4">
            @forelse ($requests as $purchaseRequest)
                @php
                    $badge = match ($purchaseRequest->status) {
                        \App\Enums\PurchaseRequestStatus::Baru => 'bg-slate-100 text-slate-700',
                        \App\Enums\PurchaseRequestStatus::Dipertimbangkan => 'bg-amber-100 text-amber-800',
                        \App\Enums\PurchaseRequestStatus::Disetujui => 'bg-indigo-100 text-indigo-800',
                        \App\Enums\PurchaseRequestStatus::Dibeli => 'bg-emerald-100 text-emerald-800',
                        \App\Enums\PurchaseRequestStatus::Ditolak => 'bg-rose-100 text-rose-800',
                    };
                @endphp
                <div class="rounded-lg border border-slate-200 p-4 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="font-semibold text-slate-900">{{ $purchaseRequest->title }}</h3>
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ $purchaseRequest->status?->label() }}</span>
                            </div>
                            <p class="text-sm text-slate-600">
                                {{ $purchaseRequest->author ?? 'Pengarang tidak diketahui' }}
                                @if ($purchaseRequest->publisher)
                                    &middot; {{ $purchaseRequest->publisher }}
                                @endif
                                @if ($purchaseRequest->isbn)
                                    &middot; ISBN {{ $purchaseRequest->isbn }}
                                @endif
                            </p>
                            <p class="text-xs text-slate-500 mt-1">
                                Pengusul: {{ $purchaseRequest->member?->name ?? 'Petugas' }}
                                &middot; {{ $purchaseRequest->requested_at?->format('d/m/Y H:i') }}
                            </p>
                            @if ($purchaseRequest->reason)
                                <p class="text-sm text-slate-600 mt-1">Alasan: {{ $purchaseRequest->reason }}</p>
                            @endif
                            @if ($purchaseRequest->note)
                                <p class="text-sm text-slate-600 mt-1">Catatan: {{ $purchaseRequest->note }}</p>
                            @endif
                            @if ($purchaseRequest->book)
                                <p class="text-sm text-emerald-700 mt-1">Buku katalog: {{ $purchaseRequest->book->title }}</p>
                            @endif
                        </div>

                        @if ($purchaseRequest->status?->nextStatuses() !== [])
                            <form method="POST" action="{{ route('admin.purchase-requests.transition', $purchaseRequest) }}" class="flex flex-col sm:flex-row gap-2 sm:items-start">
                                @csrf
                                <select name="status" class="rounded-lg border-slate-300 text-sm">
                                    @foreach ($purchaseRequest->status->nextStatuses() as $nextStatus)
                                        <option value="{{ $nextStatus->value }}">{{ $nextStatus->label() }}</option>
                                    @endforeach
                                </select>
                                <select name="book_id" class="rounded-lg border-slate-300 text-sm">
                                    <option value="">Tautkan buku (opsional)</option>
                                    @foreach ($books as $book)
                                        <option value="{{ $book->id }}" @selected($purchaseRequest->book_id === $book->id)>{{ $book->title }}</option>
                                    @endforeach
                                </select>
                                <x-text-input name="note" type="text" class="text-sm" placeholder="Catatan" />
                                <x-secondary-button type="submit">Proses</x-secondary-button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-10 text-center text-sm text-slate-500">Tidak ada usulan pengadaan pada filter ini.</div>
            @endforelse
        </div>

        <div>{{ $requests->links() }}</div>
    </div>
</x-admin-layout>
