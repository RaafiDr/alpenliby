<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Kunjungan &amp; Absensi Pengunjung</h1>
    </x-slot>

    @if (session('visit_warning'))
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ session('visit_warning') }}
        </div>
    @endif

    <div class="bg-sky-50 border border-sky-200 rounded-xl px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="text-xs sm:text-sm text-sky-900">
            <strong>Mode Kiosk Mandiri Siswa:</strong> Pasang halaman kunjungan mandiri di tablet/komputer pintu masuk tanpa perlu login petugas.
        </div>
        <a href="{{ route('kiosk.visits.index') }}" target="_blank" class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg brand-bg text-white text-xs font-semibold shrink-0 shadow-sm">
            Buka Portal Kunjungan Mandiri &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kunjungan Hari Ini</div>
            <div class="mt-1 text-2xl font-semibold text-slate-900">{{ $todayTotal }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Anggota Unik</div>
            <div class="mt-1 text-2xl font-semibold text-slate-900">{{ $uniqueMembers }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rincian Keperluan</div>
            <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-sm text-slate-600">
                @foreach ($purposes as $purpose)
                    <span>{{ $purpose->label() }}: <strong>{{ $summary[$purpose->value] ?? 0 }}</strong></span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Kiosk Scan Kartu</h2>
                <p class="text-sm text-slate-500">Scan QR/barcode kartu anggota. Scan ganda dalam {{ \App\Models\LibrarySetting::getValue('visit_dedupe_minutes', '30') }} menit tidak membuat baris baru.</p>
            </div>

            <form method="POST" action="{{ route('admin.visits.store') }}" class="space-y-4" autocomplete="off">
                @csrf
                <x-scanner-input
                    id="visit_code"
                    name="code"
                    label="Kartu Anggota"
                    placeholder="Scan QR / barcode / ketik kode anggota"
                    required
                    autofocus
                />

                <div>
                    <x-input-label for="visit_purpose" value="Keperluan" />
                    <select id="visit_purpose" name="purpose" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        @foreach ($purposes as $purpose)
                            <option value="{{ $purpose->value }}" @selected(old('purpose', 'baca') === $purpose->value)>{{ $purpose->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end">
                    <x-primary-button>Catat Kunjungan Anggota</x-primary-button>
                </div>
            </form>

            <div class="border-t border-slate-200 pt-5">
                <h3 class="text-sm font-semibold text-slate-900">Tamu Non-Anggota</h3>
                <form method="POST" action="{{ route('admin.visits.guest') }}" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <div class="sm:col-span-2">
                        <x-input-label for="visitor_name" value="Nama Tamu" />
                        <x-text-input id="visitor_name" name="visitor_name" type="text" class="mt-1 block w-full" :value="old('visitor_name')" required placeholder="Nama lengkap pengunjung" />
                    </div>
                    <div>
                        <x-input-label for="guest_institution" value="Instansi" />
                        <x-text-input id="guest_institution" name="guest_institution" type="text" class="mt-1 block w-full" :value="old('guest_institution')" placeholder="Asal instansi" />
                    </div>
                    <div>
                        <x-input-label for="guest_position" value="Jabatan" />
                        <x-text-input id="guest_position" name="guest_position" type="text" class="mt-1 block w-full" :value="old('guest_position')" placeholder="Jabatan tamu" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="guest_purpose_note" value="Keperluan" />
                        <x-text-input id="guest_purpose_note" name="purpose_note" type="text" class="mt-1 block w-full" :value="old('purpose_note')" required placeholder="Tuliskan keperluan kunjungan tamu..." />
                    </div>
                    <div class="sm:col-span-2 flex justify-end">
                        <x-secondary-button type="submit">Catat Kunjungan Tamu</x-secondary-button>
                    </div>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <h2 class="text-base font-semibold text-slate-900">Kunjungan Terbaru</h2>
            <div class="divide-y divide-slate-100 max-h-[32rem] overflow-y-auto">
                @forelse ($visits as $visit)
                    <div class="py-3 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="font-medium text-slate-900">{{ $visit->displayName() }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $visit->member?->member_code ?? ($visit->guestAffiliation() ?: 'Tamu') }} &middot; {{ $visit->displayPurpose() }} &middot; {{ $visit->method?->label() }}
                                </div>
                            </div>
                            <div class="text-xs text-slate-500 whitespace-nowrap">{{ $visit->visited_at?->format('H:i') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-sm text-slate-500 text-center">Belum ada kunjungan hari ini.</p>
                @endforelse
            </div>
            <div class="pt-2">
                {{ $visits->links() }}
            </div>
        </div>
    </div>
</x-admin-layout>
