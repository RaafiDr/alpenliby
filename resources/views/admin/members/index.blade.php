@php
    $pageMemberIds = $members->getCollection()->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
@endphp

<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">
            {{ $activeGroupLabel ? "Daftar Anggota {$activeGroupLabel}" : 'Daftar Semua Anggota' }}
        </h1>
    </x-slot>

    <div
        class="bg-white rounded-xl border border-slate-200 p-5 space-y-4"
        x-data="{
            pageIds: @js($pageMemberIds),
            selectedIds: [],
            get allSelected() {
                return this.pageIds.length > 0 && this.pageIds.every((id) => this.selectedIds.includes(id));
            },
            toggleAll() {
                if (this.allSelected) {
                    this.selectedIds = [];
                } else {
                    this.selectedIds = [...this.pageIds];
                }
            }
        }"
    >
        {{-- Quick Member Group Tabs --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 pb-3 text-xs font-semibold">
            <a
                href="{{ route('admin.members.index') }}"
                class="px-3 py-1.5 rounded-lg transition {{ $activeGroup === '' ? 'brand-bg text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
            >
                Semua Anggota
            </a>
            <a
                href="{{ route('admin.members.index', ['group' => 'siswa']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $activeGroup === 'siswa' ? 'brand-bg text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
            >
                <span>Siswa</span>
            </a>
            <a
                href="{{ route('admin.members.index', ['group' => 'guru']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $activeGroup === 'guru' ? 'brand-bg text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
            >
                <span>Guru</span>
            </a>
            <a
                href="{{ route('admin.members.index', ['group' => 'karyawan']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $activeGroup === 'karyawan' ? 'brand-bg text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
            >
                <span>Karyawan</span>
            </a>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form method="GET" action="{{ route('admin.members.index') }}" class="flex flex-wrap items-center gap-2">
                @if ($activeGroup !== '')
                    <input type="hidden" name="group" value="{{ $activeGroup }}" />
                @endif
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama, kode, NIK/NIS..."
                    class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                @if ($activeGroup === '')
                    <select name="member_type_id" class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Semua Jenis</option>
                        @foreach ($memberTypes as $type)
                            <option value="{{ $type->id }}" @selected($selectedMemberTypeId === $type->id)>{{ $type->name }} ({{ $type->resolvedCodePrefix() }})</option>
                        @endforeach
                    </select>
                @endif
                <select name="status" class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($selectedStatus === $statusOption->value)>{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <a
                href="{{ route('admin.members.create', array_filter(['group' => $activeGroup !== '' ? $activeGroup : null, 'member_type_id' => $defaultMemberTypeId > 0 ? $defaultMemberTypeId : null])) }}"
                class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700"
            >
                + Daftar {{ $activeGroupLabel ?? 'Anggota' }}
            </a>
        </div>

        {{-- F4 Multi-Card Batch Print / Save PDF Toolbar --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="text-xs text-slate-600">
                <span class="font-semibold text-slate-800">Cetak Kartu Massal (Kertas F4 &bull; 10 Kartu / Lembar, Hal. Depan &amp; Belakang Terpisah):</span>
                <span x-show="selectedIds.length === 0">Centang anggota di tabel untuk cetak sekaligus dalam 1 lembar F4.</span>
                <span x-show="selectedIds.length > 0" x-cloak class="font-semibold text-indigo-700" x-text="selectedIds.length + ' anggota dipilih.'"></span>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <form method="POST" action="{{ route('admin.members.cards-f4-pdf') }}" target="_blank" class="inline-flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="scope" value="selected" />
                    <template x-for="id in selectedIds" :key="'stream-m-' + id">
                        <input type="hidden" name="member_ids[]" :value="id" />
                    </template>
                    <button
                        type="submit"
                        :disabled="selectedIds.length === 0"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-semibold transition cursor-pointer"
                    >
                        <span>Preview / Cetak F4</span>
                        <span x-show="selectedIds.length > 0" x-cloak x-text="'(' + selectedIds.length + ')'"></span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.members.cards-f4-pdf') }}" class="inline-flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="scope" value="selected" />
                    <input type="hidden" name="download" value="1" />
                    <template x-for="id in selectedIds" :key="'dl-m-' + id">
                        <input type="hidden" name="member_ids[]" :value="id" />
                    </template>
                    <button
                        type="submit"
                        :disabled="selectedIds.length === 0"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg brand-bg disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-semibold transition cursor-pointer"
                    >
                        <span>Simpan PDF F4</span>
                    </button>
                </form>

                @if ($activeGroup !== '')
                    <form method="POST" action="{{ route('admin.members.cards-f4-pdf') }}" target="_blank" class="inline">
                        @csrf
                        <input type="hidden" name="scope" value="group" />
                        <input type="hidden" name="group" value="{{ $activeGroup }}" />
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-semibold transition cursor-pointer"
                        >
                            <span>Cetak Semua {{ $activeGroupLabel }} (F4)</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-3 w-10">
                            <input
                                type="checkbox"
                                :checked="allSelected"
                                @change="toggleAll()"
                                aria-label="Pilih semua anggota di halaman ini"
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                            />
                        </th>
                        <th class="px-4 py-3">{{ $activeGroup === 'siswa' ? 'NIS' : 'Kode' }}</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">
                            @if ($activeGroup === 'siswa')
                                Kelas
                            @elseif (in_array($activeGroup, ['guru', 'karyawan'], true))
                                Jabatan
                            @else
                                Jenis
                            @endif
                        </th>
                        <th class="px-4 py-3">Berlaku Hingga</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($members as $member)
                        <tr :class="selectedIds.includes({{ $member->id }}) ? 'bg-indigo-50/40' : ''">
                            <td class="px-3 py-3">
                                <input
                                    type="checkbox"
                                    value="{{ $member->id }}"
                                    x-model.number="selectedIds"
                                    aria-label="Pilih {{ $member->name }}"
                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                                />
                            </td>
                            <td class="px-4 py-3 font-mono font-semibold text-slate-900">
                                {{ $activeGroup === 'siswa' ? ($member->id_number ?: '-') : $member->member_code }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($member->photoDisplayUrl())
                                        <img
                                            src="{{ $member->photoDisplayUrl() }}"
                                            alt="{{ $member->name }}"
                                            class="h-9 w-9 rounded-full object-cover border border-slate-200 shrink-0"
                                        />
                                    @else
                                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-sky-100 text-sky-700 text-xs font-bold shrink-0">
                                            {{ $member->initials() }}
                                        </span>
                                    @endif
                                    <div>
                                        <a href="{{ route('admin.members.show', $member) }}" class="font-medium text-indigo-600 hover:text-indigo-800">
                                            {{ $member->name }}
                                        </a>
                                        @if ($member->is_group)
                                            <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-[11px] bg-slate-100 text-slate-700">Kelompok</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                @if (in_array($activeGroup, ['siswa', 'guru', 'karyawan'], true))
                                    {{ $member->class_name ?: '-' }}
                                @else
                                    {{ $member->memberType?->name }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $member->expired_at?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $member->status?->value === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $member->status?->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <a href="{{ route('admin.members.show', $member) }}" class="text-slate-600 hover:text-slate-900 font-medium">Detail</a>
                                <a href="{{ route('admin.members.edit', $member) }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada data anggota.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $members->links() }}
        </div>
    </div>
</x-admin-layout>
