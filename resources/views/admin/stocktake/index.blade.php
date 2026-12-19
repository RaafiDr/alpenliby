<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Stok Opname Rak</h1>
    </x-slot>

    @php($result = $result ?? null)

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="stocktakeDesk()">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">1. Pilih Rak Target</h2>
                <form method="GET" action="{{ route('admin.stocktake.index') }}" class="mt-3 flex flex-wrap items-end gap-3">
                    <div class="min-w-[16rem]">
                        <x-input-label for="shelf_id" value="Rak yang akan dihitung" />
                        <select id="shelf_id" name="shelf_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm" onchange="this.form.submit()">
                            <option value="">-- Pilih rak --</option>
                            @foreach ($shelves as $shelf)
                                <option value="{{ $shelf->id }}" @selected($selectedShelf?->id === $shelf->id)>{{ $shelf->code }} &mdash; {{ $shelf->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-secondary-button type="submit">Tampilkan</x-secondary-button>
                </form>
                @if ($selectedShelf)
                    <p class="mt-2 text-sm text-slate-600">
                        Eksemplar tercatat siap di rak ini: <strong>{{ $shelfInventoryCount }}</strong>
                    </p>
                @endif
            </div>

            @if ($selectedShelf)
                <div class="border-t border-slate-200 pt-5">
                    <h2 class="text-base font-semibold text-slate-900">2. Scan Eksemplar di Rak</h2>
                    <form method="POST" action="{{ route('admin.stocktake.process') }}" class="mt-3 space-y-4">
                        @csrf
                        <input type="hidden" name="shelf_id" value="{{ $selectedShelf->id }}" />

                        <x-scanner-input
                            id="stocktake_scan"
                            name="stocktake_scan"
                            label="Barcode / QR Eksemplar"
                            placeholder="Scan berturut-turut, tekan Enter"
                            x-model="scan"
                            @keydown.enter.prevent="addScan()"
                            autofocus
                        >
                            <x-slot:actions>
                                <button type="button" @click="addScan()" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                    Tambah
                                </button>
                            </x-slot:actions>
                        </x-scanner-input>
                        <p x-show="error" x-text="error" class="text-xs text-rose-600" style="display: none;"></p>

                        <div class="border border-slate-200 rounded-lg overflow-hidden">
                            <div class="bg-slate-50 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-slate-500 flex justify-between">
                                <span>Eksemplar Terscan</span>
                                <span x-text="codes.length + ' eksemplar'"></span>
                            </div>
                            <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                                <template x-if="codes.length === 0">
                                    <div class="px-4 py-6 text-sm text-slate-500 text-center">Belum ada eksemplar discan.</div>
                                </template>
                                <template x-for="(code, idx) in codes" :key="code">
                                    <div class="px-4 py-2 flex items-center justify-between text-sm">
                                        <span class="font-mono text-slate-700" x-text="code"></span>
                                        <input type="hidden" name="codes[]" :value="code" />
                                        <button type="button" @click="codes.splice(idx, 1)" class="text-xs text-rose-600 hover:underline">Hapus</button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="move_wrong_shelf" value="1" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                <span>Catat <strong>pindah rak</strong> untuk eksemplar salah rak</span>
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="mark_missing" value="1" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                <span>Tandai <strong>hilang</strong> eksemplar yang tidak discan</span>
                            </label>
                        </div>

                        <div class="flex justify-end">
                            <x-primary-button type="submit" x-bind:disabled="codes.length === 0">Proses Stok Opname</x-primary-button>
                        </div>
                    </form>
                </div>
            @else
                <p class="border-t border-slate-200 pt-5 text-sm text-slate-500">Pilih rak terlebih dahulu untuk mulai memindai.</p>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <h2 class="text-base font-semibold text-slate-900">Hasil Stok Opname</h2>

            @if (is_array($result))
                <div class="text-sm text-slate-700">
                    Rak <strong>{{ $result['shelf']['code'] }}</strong>: {{ $result['scanned'] }} discan,
                    {{ count($result['matched']) }} cocok.
                </div>

                @foreach ([
                    'wrong_shelf' => ['Salah Rak', 'text-amber-700'],
                    'missing' => ['Tidak Ditemukan', 'text-rose-700'],
                    'unavailable' => ['Tidak Tersedia (dipinjam/ditahan)', 'text-slate-600'],
                ] as $key => $meta)
                    @if (count($result[$key]) > 0)
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider {{ $meta[1] }}">{{ $meta[0] }} ({{ count($result[$key]) }})</h3>
                            <ul class="mt-1 space-y-1 text-xs text-slate-600">
                                @foreach ($result[$key] as $row)
                                    <li><span class="font-mono">{{ $row['barcode'] }}</span> &middot; {{ $row['title'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach

                @if (count($result['unknown']) > 0)
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">Kode Tidak Dikenal ({{ count($result['unknown']) }})</h3>
                        <ul class="mt-1 space-y-1 text-xs text-slate-600">
                            @foreach ($result['unknown'] as $code)
                                <li class="font-mono">{{ $code }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    {{ $result['moved'] }} dipindah rak, {{ $result['lost'] }} ditandai hilang.
                </div>
            @else
                <p class="text-sm text-slate-500">Hasil akan tampil setelah proses stok opname dijalankan.</p>
            @endif
        </div>
    </div>

    <script>
        function stocktakeDesk() {
            return {
                scan: '',
                error: '',
                codes: @json(collect(old('codes', []))->values()),

                addScan() {
                    this.error = '';
                    const code = this.scan.trim();

                    if (!code) {
                        return;
                    }

                    if (this.codes.includes(code)) {
                        this.error = 'Kode ini sudah discan.';
                        this.scan = '';
                        return;
                    }

                    this.codes.push(code);
                    this.scan = '';
                }
            };
        }
    </script>
</x-admin-layout>
