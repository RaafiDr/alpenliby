<x-app-layout>
    <x-slot name="header">
        <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">
            Kartu Anggota Digital
        </h1>
    </x-slot>

    <div class="max-w-4xl space-y-5">
            @include('portal._alerts')

            @if ($member === null)
                <div class="bg-white rounded-xl border border-amber-200 p-6 text-sm text-amber-800">
                    Akun portal Anda belum ditautkan ke kartu anggota perpustakaan.
                </div>
            @else
                <div class="bg-white rounded-xl border border-gray-200 p-6 grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                    <div class="space-y-3">
                        <div class="text-xs uppercase tracking-wide text-indigo-600 font-semibold">{{ config('app.name', 'Alpenliby') }}</div>
                        <h3 class="text-2xl font-bold text-gray-900">{{ $member->name }}</h3>
                        <div class="font-mono text-sm font-semibold text-gray-700">{{ $member->member_code }}</div>
                        <dl class="text-sm space-y-1 text-gray-600 pt-2">
                            <div>Jenis: <span class="font-medium text-gray-900">{{ $member->memberType?->name }}</span></div>
                            <div>Status: <span class="font-medium text-gray-900">{{ $member->status?->label() }}</span></div>
                            <div>Berlaku hingga: <span class="font-medium text-gray-900">{{ $member->expired_at?->format('d/m/Y') }}</span></div>
                        </dl>
                    </div>

                    <div class="text-center border border-gray-200 rounded-xl p-5 space-y-3">
                        <img src="{{ $qrUri }}" alt="QR Kartu Anggota" class="mx-auto h-40 w-40" />
                        <div class="text-xs text-gray-500">Tunjukkan QR ini di meja petugas atau scanner pintu masuk.</div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-3">
                    <h3 class="text-base font-semibold text-gray-900">Riwayat Sanksi</h3>
                    <div class="divide-y divide-gray-100 text-sm">
                        @forelse ($sanctions as $sanction)
                            <div class="py-2.5 flex items-center justify-between">
                                <div>
                                    <span class="font-medium text-gray-900">{{ $sanction->type?->label() }}</span>
                                    <span class="text-gray-600">— {{ $sanction->reason }}</span>
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $sanction->status?->label() }} ({{ $sanction->start_date?->format('d/m/Y') }})
                                </div>
                            </div>
                        @empty
                            <p class="text-gray-500 py-2">Tidak ada catatan sanksi. Terima kasih selalu mengembalikan tepat waktu.</p>
                        @endforelse
                    </div>
                </div>
            @endif
    </div>
</x-app-layout>
