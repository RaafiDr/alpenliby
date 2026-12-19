<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Cek Kode &amp; Eksemplar</h1>
    </x-slot>

    <div x-data="lookupDesk()" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 lg:col-span-2">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Scan Barcode, Kode Anggota, atau QR</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Gunakan pemindai USB, ketik manual, atau tombol kamera. Data yang tampil hanya untuk pengecekan,
                    bukan transaksi.
                </p>
            </div>

            <x-scanner-input
                id="lookup_code"
                name="lookup_code"
                label="Kode barcode / member code / QR token"
                placeholder="Contoh: BK-000001-01 atau AG-2026-00001"
                x-model="code"
                @keydown.enter.prevent="lookup()"
                autofocus
            >
                <x-slot:actions>
                    <button
                        type="button"
                        @click="lookup()"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Cek Kode
                    </button>
                </x-slot:actions>
            </x-scanner-input>

            <p x-show="loading" x-cloak class="text-sm text-slate-500">Mencari data…</p>
            <p x-show="error" x-text="error" class="text-sm text-rose-600"></p>

            <div x-show="result === null && !loading && !error" x-cloak class="rounded-lg bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                Hasil scan akan tampil di panel sebelah.
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-base font-semibold text-slate-900">Hasil Pengecekan</h2>

            <template x-if="result && result.type === 'copy'">
                <div class="mt-4 space-y-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-mono text-xs font-semibold text-indigo-600" x-text="result.data.barcode"></div>
                            <div class="mt-1 text-lg font-bold text-slate-900" x-text="result.data.book?.title || 'Tanpa judul'"></div>
                            <div class="text-slate-600" x-text="result.data.book?.author || '-'"></div>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700" x-text="result.data.status_label"></span>
                    </div>

                    <dl class="space-y-2 border-t border-slate-100 pt-3">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Rak</dt>
                            <dd class="font-medium text-slate-900" x-text="result.data.shelf ? result.data.shelf.code + ' — ' + result.data.shelf.name : '-'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Posisi</dt>
                            <dd class="font-medium text-slate-900" x-text="result.data.location_label"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Kondisi</dt>
                            <dd class="font-medium text-slate-900" x-text="result.data.condition"></dd>
                        </div>
                    </dl>

                    <div x-show="result.data.active_loan" x-cloak class="space-y-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                        <div class="font-semibold">Sedang dipinjam</div>
                        <div>
                            Peminjam:
                            <span class="font-medium" x-text="result.data.active_loan?.member_name"></span>
                            (<span x-text="result.data.active_loan?.member_code"></span>)
                        </div>
                        <div>Jatuh tempo: <span class="font-medium" x-text="result.data.active_loan?.due_date"></span></div>
                        <div>
                            Perkiraan denda:
                            <span class="font-medium" x-text="'Rp' + Number(result.data.active_loan?.estimated_fine || 0).toLocaleString('id-ID')"></span>
                        </div>
                    </div>

                    <div x-show="!result.data.active_loan" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800">
                        Eksemplar tersedia untuk dipinjam.
                    </div>
                </div>
            </template>

            <template x-if="result && result.type === 'member'">
                <div class="mt-4 space-y-4 text-sm">
                    <div>
                        <div class="font-mono text-xs font-semibold text-indigo-600" x-text="result.data.member_code"></div>
                        <div class="mt-1 text-lg font-bold text-slate-900" x-text="result.data.name"></div>
                        <div class="text-slate-600" x-text="result.data.member_type"></div>
                    </div>

                    <dl class="space-y-2 border-t border-slate-100 pt-3">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Status</dt>
                            <dd class="font-medium text-slate-900" x-text="result.data.status_label"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Berlaku sampai</dt>
                            <dd class="font-medium text-slate-900" x-text="result.data.expired_at || '-'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Kuota pinjam</dt>
                            <dd class="font-medium text-slate-900" x-text="result.data.active_loans_count + ' / ' + result.data.max_loans"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Denda belum lunas</dt>
                            <dd class="font-medium text-rose-600" x-text="'Rp' + Number(result.data.unpaid_fines_total).toLocaleString('id-ID')"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Estimasi jatuh tempo</dt>
                            <dd class="font-medium text-indigo-600" x-text="result.data.estimated_due_date"></dd>
                        </div>
                    </dl>

                    <div x-show="result.data.is_expired" x-cloak class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800">
                        Kartu anggota sudah kedaluwarsa. Perbarui keanggotaan sebelum meminjamkan buku.
                    </div>
                </div>
            </template>
        </div>
    </div>

    <script>
        function lookupDesk() {
            return {
                code: '',
                loading: false,
                error: '',
                result: null,

                async lookup() {
                    this.error = '';
                    this.result = null;

                    const code = this.code.trim();
                    if (!code) return;

                    this.loading = true;

                    try {
                        const response = await fetch(
                            `{{ route('admin.api.lookup') }}?scope=all&code=${encodeURIComponent(code)}`,
                        );
                        const payload = await response.json();

                        if (!response.ok) {
                            this.error = payload.message || 'Data tidak ditemukan.';
                            return;
                        }

                        this.result = payload;
                    } catch (error) {
                        this.error = 'Gagal menghubungi server. Periksa koneksi Anda.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        }
    </script>
</x-admin-layout>
