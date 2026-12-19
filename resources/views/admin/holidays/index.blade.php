<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Kalender Hari Libur ({{ $year }})</h1>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6" x-data="holidayForm()">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Tambah Hari Libur</h2>
            <form method="POST" action="{{ route('admin.holidays.store') }}" class="space-y-4">
                @csrf
                <div>
                    <x-input-label for="date" value="Tanggal" />
                    <x-text-input id="date" name="date" type="date" class="mt-1 block w-full" x-model="date" required />
                </div>
                <div>
                    <x-input-label for="name" value="Keterangan Libur" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="mis. Hari Kemerdekaan RI" />
                </div>
                <div>
                    <x-input-label for="type" value="Jenis" />
                    <select id="type" name="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($types as $typeOption)
                            <option value="{{ $typeOption->value }}" @selected(old('type', 'nasional') === $typeOption->value)>
                                {{ $typeOption->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-2">
                    <x-secondary-button type="button" class="w-full justify-center" x-on:click="preview()" x-bind:disabled="loading">
                        <span x-show="!loading">Pratinjau Dampak Jatuh Tempo</span>
                        <span x-show="loading" style="display: none;">Menghitung…</span>
                    </x-secondary-button>
                    <x-primary-button class="w-full justify-center">Simpan Hari Libur</x-primary-button>
                </div>
            </form>

            <div x-show="message !== ''" style="display: none;" class="mt-4 rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                <p class="font-medium" x-text="message"></p>

                <template x-if="items.length > 0">
                    <ul class="mt-2 space-y-1.5 text-xs">
                        <template x-for="item in items" :key="item.loan_item_id">
                            <li class="border-t border-indigo-100 pt-1.5">
                                <span class="font-mono" x-text="item.barcode"></span> —
                                <span x-text="item.book_title"></span>
                                (<span x-text="item.member_name"></span>)
                                <span class="text-indigo-600" x-text="' : ' + item.current_due_date + ' → ' + item.projected_due_date"></span>
                            </li>
                        </template>
                    </ul>
                </template>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Daftar Hari Libur</h2>
                <form method="GET" action="{{ route('admin.holidays.index') }}" class="flex items-center gap-2">
                    <input type="number" name="year" value="{{ $year }}" min="2020" max="2099" class="w-24 rounded-lg border-slate-300 text-sm" />
                    <x-secondary-button type="submit">Tahun</x-secondary-button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($holidays as $holiday)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $holiday->date?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ $holiday->name }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $holiday->type?->label() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}" onsubmit="return confirm('Hapus hari libur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-800 font-medium">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada hari libur tercatat untuk tahun {{ $year }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function holidayForm() {
            return {
                date: @json(old('date', '')),
                items: [],
                message: '',
                loading: false,

                async preview() {
                    if (!this.date) {
                        this.message = 'Isi tanggal libur terlebih dahulu.';
                        this.items = [];

                        return;
                    }

                    this.loading = true;
                    this.message = '';
                    this.items = [];

                    try {
                        const response = await fetch(@json(route('admin.holidays.preview')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ date: this.date }),
                        });

                        const payload = await response.json();

                        if (!response.ok) {
                            this.message = payload.message || 'Gagal menghitung pratinjau.';
                            return;
                        }

                        this.items = payload.items || [];
                        this.message = payload.message;
                    } catch (error) {
                        this.message = 'Gagal menghitung pratinjau dampak libur.';
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }
    </script>
</x-admin-layout>
