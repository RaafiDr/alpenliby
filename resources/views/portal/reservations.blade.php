<x-app-layout>
    <x-slot name="header">
        <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">
            Reservasi Saya
        </h1>
    </x-slot>

    <div class="space-y-5">
            @include('portal._alerts')

            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Daftar Antrean &amp; Pengambilan</h3>
                    <a href="{{ route('portal.catalog') }}" class="text-sm font-medium text-indigo-600 hover:underline">+ Reservasi dari Katalog</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Judul Buku</th>
                                <th class="px-4 py-3">Tanggal Pesan</th>
                                <th class="px-4 py-3">Batas Ambil</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($reservations as $reservation)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $reservation->book?->title }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $reservation->reserved_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $reservation->hold_until?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ $reservation->status?->label() }}</td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($reservation->isWaiting() || $reservation->isReady())
                                            <form method="POST" action="{{ route('portal.reservations.cancel', $reservation) }}">
                                                @csrf
                                                <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">
                                                    Batalkan
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada reservasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
    </div>
</x-app-layout>
