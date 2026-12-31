<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Detail Anggota — {{ $member->name }}</h1>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-4">
                    @if ($member->photoDisplayUrl())
                        <img
                            src="{{ $member->photoDisplayUrl() }}"
                            alt="{{ $member->name }}"
                            class="h-20 w-20 rounded-xl object-cover border border-slate-200 bg-slate-50 shrink-0"
                        />
                    @else
                        <div class="h-20 w-20 rounded-xl bg-sky-100 text-sky-700 font-bold text-xl flex items-center justify-center border border-sky-200 shrink-0">
                            {{ $member->initials() }}
                        </div>
                    @endif
                    <div>
                        <div class="font-mono text-sm text-indigo-600 font-semibold">{{ $member->member_code }}</div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $member->name }}</h2>
                        <div class="text-sm text-slate-500">{{ $member->memberType?->name }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.members.edit', $member) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Ubah
                    </a>
                    <form method="POST" action="{{ route('admin.members.destroy', $member) }}" onsubmit="return confirm('Hapus anggota ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-300 text-sm font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                    </form>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm border-t border-slate-100 pt-4">
                <div>
                    <dt class="text-xs text-slate-500">Status</dt>
                    <dd class="font-medium">
                        {{ $member->status?->label() }}
                        @if ($member->suspended_until)
                            <span class="text-xs text-rose-600">(suspend s.d. {{ $member->suspended_until->format('d/m/Y') }})</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Masa Berlaku</dt>
                    <dd class="font-medium">{{ $member->joined_at?->format('d/m/Y') }} s.d. {{ $member->expired_at?->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">NIK / NIS / NIM</dt>
                    <dd class="font-medium">{{ $member->id_number ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Email / Telepon</dt>
                    <dd class="font-medium">{{ $member->email ?: '-' }} / {{ $member->phone ?: '-' }}</dd>
                </div>
                @php
                    $memberTypePrefix = $member->memberType?->resolvedCodePrefix();
                    $memberTypeLower = mb_strtolower((string) ($member->memberType?->name ?? ''));
                    $isStaffMemberType = in_array($memberTypePrefix, ['GR', 'KR'], true)
                        || str_contains($memberTypeLower, 'guru')
                        || str_contains($memberTypeLower, 'karyawan');
                @endphp
                <div>
                    <dt class="text-xs text-slate-500">{{ $isStaffMemberType ? 'Jabatan' : 'Kelas / Tahun Ajaran' }}</dt>
                    <dd class="font-medium">
                        {{ $member->class_name ?: '-' }}
                        @if (! $isStaffMemberType && $member->academic_year)
                            ({{ $member->academic_year }})
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Alamat</dt>
                    <dd class="font-medium">{{ $member->address ?: '-' }}</dd>
                </div>
            </dl>

            <div class="border-t border-slate-100 pt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900 mb-2">Sanksi Terakhir</h3>
                    <ul class="space-y-2 text-sm">
                        @forelse ($sanctions as $sanction)
                            <li class="rounded-lg border border-slate-200 px-3 py-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium {{ $sanction->type?->value === 'suspend' ? 'text-rose-600' : 'text-amber-600' }}">
                                        {{ $sanction->type?->label() }}
                                    </span>
                                    <span class="text-xs text-slate-500">{{ $sanction->status?->label() }}</span>
                                </div>
                                <div class="text-xs text-slate-600 mt-0.5">{{ $sanction->reason }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $sanction->start_date?->format('d/m/Y') }}
                                    @if ($sanction->end_date)
                                        s.d. {{ $sanction->end_date->format('d/m/Y') }}
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="text-slate-500">Tidak ada sanksi tercatat.</li>
                        @endforelse
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-slate-900 mb-2">Reservasi Aktif</h3>
                    <ul class="space-y-2 text-sm">
                        @forelse ($activeReservations as $reservation)
                            <li class="rounded-lg border border-slate-200 px-3 py-2">
                                <div class="font-medium text-slate-900">{{ $reservation->book?->title }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $reservation->status?->label() }}
                                    @if ($reservation->hold_until)
                                        — batas ambil {{ $reservation->hold_until->format('d/m/Y') }}
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="text-slate-500">Tidak ada reservasi aktif.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Kartu QR Anggota</h2>
            <div class="border border-slate-200 rounded-lg p-4 space-y-3 text-center">
                <div class="font-mono text-xs font-semibold">{{ $member->member_code }}</div>
                <img src="{{ $qrUri }}" alt="QR Code" class="mx-auto h-28 w-28" />
                <div class="text-[11px] text-slate-500 break-all">{{ $qrUrl }}</div>
            </div>

            <div class="flex flex-col gap-2">
                <a href="{{ route('admin.members.card-pdf', $member) }}" target="_blank" class="w-full text-center px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                    Cetak Kartu Anggota (PDF)
                </a>
                <form method="POST" action="{{ route('admin.members.rotate-qr', $member) }}">
                    @csrf
                    <button type="submit" class="w-full px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
                        Rotasi Token QR
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
