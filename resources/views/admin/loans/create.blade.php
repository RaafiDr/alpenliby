<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">{{ $pageHeading ?? 'Transaksi Peminjaman' }}</h1>
    </x-slot>

    <div
        x-data="loanDesk()"
        class="grid grid-cols-1 lg:grid-cols-3 gap-6"
    >
        @if (! empty($groupMode))
            <div class="lg:col-span-3 rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                Mode peminjaman kelompok: scan kartu anggota kelompok, lalu scan banyak eksemplar sekaligus dalam satu transaksi. Kuota mengikuti jenis anggota kelompok.
            </div>
        @endif
        @isset($activeSanctions)
            @if ($activeSanctions->isNotEmpty())
                <div class="lg:col-span-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <div class="font-semibold">Perhatian: anggota memiliki sanksi aktif</div>
                    <ul class="mt-1 list-disc list-inside">
                        @foreach ($activeSanctions as $sanction)
                            <li>{{ $sanction->type?->label() }} — {{ $sanction->reason }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endisset
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <form method="POST" action="{{ $storeRoute ?? route('admin.loans.store') }}" class="space-y-5">
                @csrf

                <div>
                    <x-scanner-input
                        id="member_code"
                        name="member_code"
                        label="1. Scan / Ketik Kode Kartu Anggota (atau QR Token)"
                        placeholder="Contoh: AG-2026-00001"
                        x-model="memberCode"
                        @keydown.enter.prevent="lookupMember()"
                        required
                        autofocus
                    >
                        <x-slot:actions>
                            <button type="button" @click="lookupMember()" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                Cek Anggota
                            </button>
                        </x-slot:actions>
                    </x-scanner-input>
                    <p x-show="memberError" x-text="memberError" class="mt-1 text-xs text-rose-600" style="display: none;"></p>
                </div>

                <div>
                    <x-scanner-input
                        id="copy_scan"
                        name="copy_scan"
                        label="2. Scan Barcode / QR Eksemplar Buku (tekan Enter untuk menambah)"
                        placeholder="Contoh: BK-000001-01"
                        x-model="copyScan"
                        @keydown.enter.prevent="addCopy()"
                    >
                        <x-slot:actions>
                            <button type="button" @click="addCopy()" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                Tambah Buku
                            </button>
                        </x-slot:actions>
                    </x-scanner-input>
                    <p x-show="copyError" x-text="copyError" class="mt-1 text-xs text-rose-600" style="display: none;"></p>
                </div>

                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="bg-slate-50 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-slate-500 flex justify-between">
                        <span>Daftar Eksemplar Akan Dipinjam</span>
                        <span x-text="copies.length + ' buku'"></span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <template x-if="copies.length === 0">
                            <div class="px-4 py-6 text-sm text-slate-500 text-center">Belum ada buku yang discan.</div>
                        </template>
                        <template x-for="(item, idx) in copies" :key="item.barcode">
                            <div class="px-4 py-3 flex items-center justify-between text-sm">
                                <div>
                                    <div class="font-medium text-slate-900" x-text="item.title"></div>
                                    <div class="text-xs font-mono text-slate-500" x-text="item.barcode"></div>
                                    <input type="hidden" name="copy_codes[]" :value="item.barcode" />
                                </div>
                                <button type="button" @click="copies.splice(idx, 1)" class="text-xs text-rose-600 hover:underline">Hapus</button>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.loans.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
                    <x-primary-button type="submit">Proses Peminjaman</x-primary-button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Info Peminjam</h2>
            <template x-if="!memberInfo">
                <p class="text-sm text-slate-500">Scan kartu anggota untuk melihat kuota pinjaman, status, denda, dan estimasi jatuh tempo.</p>
            </template>
            <template x-if="memberInfo">
                <dl class="space-y-2.5 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Nama</dt>
                        <dd class="font-semibold text-slate-900" x-text="memberInfo.name"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Jenis / Status</dt>
                        <dd x-text="memberInfo.member_type + ' — ' + memberInfo.status_label"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Kuota Pinjam</dt>
                        <dd x-text="memberInfo.active_loans_count + ' / ' + memberInfo.max_loans + ' sedang dipinjam'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Denda Belum Lunas</dt>
                        <dd x-text="'Rp' + Number(memberInfo.unpaid_fines_total).toLocaleString('id-ID')"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Estimasi Jatuh Tempo</dt>
                        <dd class="font-semibold text-indigo-600" x-text="memberInfo.estimated_due_date"></dd>
                    </div>
                    <template x-if="memberInfo.active_sanctions && memberInfo.active_sanctions.length > 0">
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2">
                            <dt class="text-xs font-semibold text-amber-800">Sanksi Aktif</dt>
                            <template x-for="sanction in memberInfo.active_sanctions" :key="sanction.id">
                                <dd class="text-xs text-amber-700 mt-1">
                                    <span class="font-semibold" x-text="sanction.type_label"></span> —
                                    <span x-text="sanction.reason"></span>
                                    <span x-show="sanction.end_date" x-text="' (s.d. ' + sanction.end_date + ')'"></span>
                                </dd>
                            </template>
                        </div>
                    </template>
                </dl>
            </template>
        </div>
    </div>

    <script>
        function loanDesk() {
            return {
                memberCode: @json(old('member_code', $selectedMember?->member_code ?? '')),
                memberInfo: null,
                memberError: '',
                copyScan: '',
                copyError: '',
                copies: @json(collect(old('copy_codes', []))->map(fn ($c) => ['barcode' => $c, 'title' => $c])->values()),

                async lookupMember() {
                    this.memberError = '';
                    const code = this.memberCode.trim();
                    if (!code) return;

                    const res = await fetch(`{{ route('admin.api.lookup') }}?scope=member&code=${encodeURIComponent(code)}`);
                    const payload = await res.json();

                    if (!res.ok) {
                        this.memberInfo = null;
                        this.memberError = payload.message || 'Anggota tidak ditemukan.';
                        return;
                    }

                    this.memberInfo = payload.data;
                    this.memberCode = payload.data.member_code;
                    document.getElementById('copy_scan')?.focus();
                },

                async addCopy() {
                    this.copyError = '';
                    const code = this.copyScan.trim();
                    if (!code) return;

                    const res = await fetch(`{{ route('admin.api.lookup') }}?scope=copy&code=${encodeURIComponent(code)}`);
                    const payload = await res.json();

                    if (!res.ok) {
                        this.copyError = payload.message || 'Eksemplar tidak ditemukan.';
                        return;
                    }

                    const data = payload.data;
                    if (this.copies.some((c) => c.barcode === data.barcode)) {
                        this.copyError = 'Eksemplar ini sudah ada di daftar.';
                        this.copyScan = '';
                        return;
                    }

                    this.copies.push({
                        barcode: data.barcode,
                        title: data.book?.title || data.barcode,
                    });
                    this.copyScan = '';
                }
            };
        }
    </script>
</x-admin-layout>
