<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Kenaikan Kelas &amp; Tahun Ajaran</h1>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-4" x-data="{ action: 'promote' }">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Pilih Kelompok Anggota</h2>
                <form method="GET" action="{{ route('admin.promotions.index') }}" class="mt-3 flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="class_filter" value="Kelas" />
                        <select id="class_filter" name="class_name" class="mt-1 block rounded-lg border-slate-300 text-sm">
                            <option value="">Semua Kelas</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class }}" @selected($selectedClass === $class)>{{ $class }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="year_filter" value="Tahun Ajaran" />
                        <select id="year_filter" name="academic_year" class="mt-1 block rounded-lg border-slate-300 text-sm">
                            <option value="">Semua Tahun</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-secondary-button type="submit">Tampilkan</x-secondary-button>
                </form>
                @if ($blockedCount > 0)
                    <p class="mt-2 text-xs text-amber-700">{{ $blockedCount }} anggota masih memiliki pinjaman/denda dan tidak bisa dinonaktifkan sebelum diselesaikan.</p>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.promotions.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <x-input-label for="action" value="Tindakan" />
                        <select id="action" name="action" x-model="action" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                            <option value="promote">Naikkan kelas / perpanjang kartu</option>
                            <option value="graduate">Luluskan (nonaktifkan)</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="class_name" value="Kelas Baru" />
                        <x-text-input id="class_name" name="class_name" type="text" class="mt-1 block w-full" :value="old('class_name')" placeholder="mis. XI IPA 1" x-bind:disabled="action === 'graduate'" />
                    </div>
                    <div>
                        <x-input-label for="academic_year" value="Tahun Ajaran Baru" />
                        <x-text-input id="academic_year" name="academic_year" type="text" class="mt-1 block w-full" :value="old('academic_year')" placeholder="mis. 2027/2028" x-bind:disabled="action === 'graduate'" />
                    </div>
                    <div class="sm:col-span-3">
                        <x-input-label for="expired_at" value="Perpanjang Kartu Sampai (opsional)" />
                        <x-text-input id="expired_at" name="expired_at" type="date" class="mt-1 block w-full sm:w-64" :value="old('expired_at')" x-bind:disabled="action === 'graduate'" />
                    </div>
                </div>

                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="bg-slate-50 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Anggota Kandidat ({{ $preview->count() }})
                    </div>
                    <div class="divide-y divide-slate-100 max-h-[30rem] overflow-y-auto">
                        @forelse ($preview as $row)
                            <label class="flex items-start gap-3 px-4 py-3 text-sm {{ $row['can_deactivate'] ? '' : 'bg-amber-50/60' }}">
                                <input
                                    type="checkbox"
                                    name="member_ids[]"
                                    value="{{ $row['member']->id }}"
                                    class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    x-bind:disabled="action === 'graduate' && {{ $row['can_deactivate'] ? 'false' : 'true' }}"
                                />
                                <span class="flex-1">
                                    <span class="font-medium text-slate-900">{{ $row['member']->name }}</span>
                                    <span class="font-mono text-xs text-slate-500">{{ $row['member']->member_code }}</span>
                                    <span class="block text-xs text-slate-600">
                                        Kelas: {{ $row['member']->class_name ?? '-' }}
                                        @if ($row['member']->academic_year)
                                            / {{ $row['member']->academic_year }}
                                        @endif
                                        &middot; Status: {{ $row['member']->status?->label() }}
                                        &middot; Kartu s.d. {{ $row['member']->expired_at?->format('d/m/Y') ?? '-' }}
                                    </span>
                                    @if ($row['blockers'] !== [])
                                        <span class="block text-xs text-amber-700 mt-0.5">Tidak bisa dinonaktifkan: {{ implode(', ', $row['blockers']) }}</span>
                                    @endif
                                </span>
                            </label>
                        @empty
                            <div class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada anggota pada filter ini.</div>
                        @endforelse
                    </div>
                </div>

                <div class="flex justify-end">
                    <x-primary-button x-bind:disabled="action === 'graduate' && {{ $blockedCount > 0 ? 'true' : 'false' }}">
                        Proses Perubahan
                    </x-primary-button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <h2 class="text-base font-semibold text-slate-900">Riwayat Batch</h2>
            <p class="text-xs text-slate-500">Batch dapat dibatalkan selama belum ada transaksi baru untuk anggota terkait.</p>

            <div class="space-y-3 max-h-[36rem] overflow-y-auto">
                @forelse ($batches as $batch)
                    <div class="rounded-lg border border-slate-200 p-3 text-sm space-y-1">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-medium text-slate-900">
                                    {{ ($batch['detail']['kind'] ?? '') === 'graduate' ? 'Pelulusan' : 'Kenaikan Kelas' }}
                                </div>
                                <div class="text-xs text-slate-500">
                                    {{ $batch['log']->created_at?->format('d/m/Y H:i') }} &middot;
                                    {{ $batch['log']->user?->name ?? '-' }}
                                </div>
                            </div>
                            @if ($batch['undone'])
                                <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">Dibatalkan</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-600">
                            {{ count($batch['detail']['before'] ?? []) }} anggota
                        </div>
                        @if (! $batch['undone'])
                            <form method="POST" action="{{ route('admin.promotions.undo', $batch['log']) }}">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Batalkan batch ini</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada riwayat kenaikan kelas.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-admin-layout>
