@php
    $brandName = $branding['name'] ?? config('app.name', 'Alpenliby');
    $brandSubtitle = $branding['subtitle'] ?: 'Perpustakaan Sekolah';
    $primaryColor = $branding['theme_hex'] ?? '#0284c7';
    $darkNavy = '#0b1d3a';
    $logoUri = $branding['logo_data_uri'] ?? $fallbackLogoUri ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <style>
            @page {
                size: 215mm 330mm;
                margin: 9mm 11mm;
            }
            html, body {
                margin: 0;
                padding: 0;
                font-family: DejaVu Sans, sans-serif;
                color: #0f172a;
                background-color: #ffffff;
            }
            .sheet {
                width: 100%;
                page-break-after: always;
            }
            .sheet:last-child {
                page-break-after: auto;
            }
            table {
                width: 100%;
                border-collapse: collapse;
            }
            table.grid {
                width: 100%;
                border-collapse: separate;
                border-spacing: 5mm 4.5mm;
                table-layout: fixed;
            }
            td.grid-cell {
                width: 50%;
                vertical-align: top;
                padding: 0;
            }
            .card-box {
                width: 100%;
                border: 0.5pt solid #94a3b8;
                box-sizing: border-box;
                overflow: hidden;
            }
            .card-front {
                width: 100%;
                height: 54mm;
                background-color: #f8fafc;
                overflow: hidden;
            }
            .card-back {
                width: 100%;
                height: 54mm;
                background-color: #ffffff;
                overflow: hidden;
            }
            .front-header {
                background-color: {{ $darkNavy }};
                color: #ffffff;
                padding: 2mm 3.2mm;
            }
            .accent-stripe {
                width: 100%;
                height: 1.1mm;
                background-color: {{ $primaryColor }};
            }
            .logo-badge {
                width: 7.6mm;
                height: 7.6mm;
                background-color: #ffffff;
                border-radius: 50%;
                padding: 0.3mm;
                line-height: 0;
                font-size: 0;
            }
            .brand-title {
                font-size: 7.2pt;
                font-weight: bold;
                color: #ffffff;
                line-height: 1.15;
                letter-spacing: 0.3pt;
            }
            .brand-sub {
                font-size: 5.2pt;
                color: #bae6fd;
                line-height: 1.2;
                margin-top: 0.4mm;
            }
            .type-badge {
                display: inline-block;
                background-color: {{ $primaryColor }};
                color: #ffffff;
                font-size: 6pt;
                font-weight: bold;
                letter-spacing: 0.4pt;
                padding: 0.9mm 2mm;
                border-radius: 1mm;
                text-align: center;
            }
            .front-body {
                padding: 2.3mm 3.2mm 1.6mm 3.2mm;
            }
            .photo-frame {
                width: 16mm;
                height: 20mm;
                border: 0.8pt solid {{ $primaryColor }};
                background-color: #ffffff;
                border-radius: 1.4mm;
                overflow: hidden;
            }
            .photo-initials {
                padding-top: 6.2mm;
                text-align: center;
                font-size: 10.5pt;
                font-weight: bold;
                color: {{ $primaryColor }};
            }
            .member-name {
                font-size: 7.6pt;
                font-weight: bold;
                color: {{ $darkNavy }};
                line-height: 1.2;
                margin-bottom: 1mm;
            }
            .code-pill {
                display: inline-block;
                font-family: DejaVu Sans Mono, monospace;
                font-size: 6.6pt;
                font-weight: bold;
                color: {{ $darkNavy }};
                background-color: #e0f2fe;
                border: 0.5pt solid #bae6fd;
                padding: 0.5mm 1.5mm;
                border-radius: 0.9mm;
                margin-bottom: 1.1mm;
            }
            .meta-line {
                font-size: 5.5pt;
                color: #334155;
                line-height: 1.35;
            }
            .meta-label {
                color: #64748b;
            }
            .front-hint {
                margin-top: 1.8mm;
                padding-top: 1.1mm;
                border-top: 0.5pt solid #cbd5e1;
                font-size: 5pt;
                color: #64748b;
                line-height: 1.3;
            }
            .qr-card {
                background-color: #ffffff;
                border: 0.7pt solid #cbd5e1;
                border-radius: 1.8mm;
                padding: 1.5mm 1.5mm 1.1mm 1.5mm;
                text-align: center;
                width: 24mm;
                margin-left: auto;
            }
            .qr-img {
                width: 21mm;
                height: 21mm;
                display: block;
                margin: 0 auto;
            }
            .qr-caption {
                font-size: 4.8pt;
                font-weight: bold;
                color: {{ $darkNavy }};
                letter-spacing: 0.3pt;
                margin-top: 0.7mm;
            }
            .back-header {
                background-color: {{ $darkNavy }};
                color: #ffffff;
                padding: 2mm 3.6mm;
                font-size: 6.4pt;
                font-weight: bold;
                letter-spacing: 0.35pt;
            }
            .back-body {
                padding: 2.3mm 3.6mm 1.8mm 3.6mm;
            }
            .back-summary {
                background-color: #f1f5f9;
                border-left: 1.2mm solid {{ $primaryColor }};
                padding: 1.3mm 2mm;
                margin-bottom: 1.8mm;
                font-size: 6pt;
                color: {{ $darkNavy }};
                line-height: 1.3;
            }
            .rules-title {
                font-size: 5.6pt;
                font-weight: bold;
                color: {{ $darkNavy }};
                text-transform: uppercase;
                letter-spacing: 0.3pt;
                margin-bottom: 0.9mm;
            }
            .rules {
                font-size: 5.5pt;
                color: #334155;
                line-height: 1.4;
            }
            .back-footer {
                margin-top: 1.8mm;
                padding-top: 1.2mm;
                border-top: 0.5pt solid #e2e8f0;
                font-size: 5.2pt;
                color: {{ $primaryColor }};
                line-height: 1.25;
            }
        </style>
    </head>
    <body>
        @foreach ($items->chunk(10) as $sheetItems)
            {{-- Halaman Depan (maks. 10 kartu: 2 kolom x 5 baris) --}}
            <div class="sheet">
                <table class="grid">
                    @foreach ($sheetItems->chunk(2) as $rowPair)
                        <tr>
                            @foreach ($rowPair as $item)
                                @php
                                    $member = $item['member'];
                                    $memberTypeLabel = \Illuminate\Support\Str::upper($member->memberType?->name ?? 'ANGGOTA');
                                    $memberNameUpper = \Illuminate\Support\Str::upper($member->name);
                                @endphp
                                <td class="grid-cell">
                                    <div class="card-box">
                                        <div class="card-front">
                                            <div class="front-header">
                                                <table>
                                                    <tr>
                                                        @if (! empty($logoUri))
                                                            <td style="width: 9.4mm; vertical-align: middle; padding-right: 1.8mm;">
                                                                <div class="logo-badge">
                                                                    <img src="{{ $logoUri }}" alt="Logo" style="width: 7.6mm; height: 7.6mm; display: block; border-radius: 50%;" />
                                                                </div>
                                                            </td>
                                                        @endif
                                                        <td style="vertical-align: middle;">
                                                            <div class="brand-title">{{ \Illuminate\Support\Str::upper($brandName) }}</div>
                                                            <div class="brand-sub">{{ \Illuminate\Support\Str::upper($brandSubtitle) }}</div>
                                                        </td>
                                                        <td style="vertical-align: middle; text-align: right; width: 21mm;">
                                                            <span class="type-badge">{{ $memberTypeLabel }}</span>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="accent-stripe"></div>

                                            <div class="front-body">
                                                <table>
                                                    <tr>
                                                        <td style="width: 63%; vertical-align: top; padding-right: 2.2mm;">
                                                            <table>
                                                                <tr>
                                                                    <td style="width: 17mm; vertical-align: top;">
                                                                        <div class="photo-frame">
                                                                            @if (! empty($item['photoUri']))
                                                                                <img src="{{ $item['photoUri'] }}" alt="Foto Anggota" style="width: 16mm; height: 20mm; object-fit: cover; display: block;" />
                                                                            @else
                                                                                <div class="photo-initials">{{ $member->initials() }}</div>
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                    <td style="vertical-align: top; padding-left: 2mm;">
                                                                        <div class="member-name">{{ \Illuminate\Support\Str::limit($memberNameUpper, 32) }}</div>
                                                                        <div class="code-pill">{{ $member->member_code }}</div>
                                                                        <div class="meta-line">
                                                                            <span class="meta-label">Berlaku s.d.</span>
                                                                            <strong>{{ $member->expired_at?->format('d-m-Y') ?? '-' }}</strong>
                                                                        </div>
                                                                        @if ($member->class_name)
                                                                            <div class="meta-line">
                                                                                <span class="meta-label">Unit:</span>
                                                                                {{ \Illuminate\Support\Str::limit($member->class_name, 18) }}
                                                                            </div>
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                            </table>

                                                            <div class="front-hint">
                                                                Kartu identitas resmi anggota perpustakaan. Pindai QR Code untuk verifikasi status keanggotaan aktif.
                                                            </div>
                                                        </td>
                                                        <td style="width: 37%; vertical-align: middle; text-align: right;">
                                                            <div class="qr-card">
                                                                <img class="qr-img" src="{{ $item['qrUri'] }}" alt="QR Code" />
                                                                <div class="qr-caption">PINDAI QR ANGGOTA</div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            @endforeach

                            @if ($rowPair->count() === 1)
                                <td class="grid-cell"></td>
                            @endif
                        </tr>
                    @endforeach
                </table>
            </div>

            {{-- Halaman Belakang (kolom dicerminkan kanan-kiri agar pas saat cetak bolak-balik F4) --}}
            <div class="sheet">
                <table class="grid">
                    @foreach ($sheetItems->chunk(2) as $rowPair)
                        @php
                            $rowValues = $rowPair->values();
                            $leftBack = $rowValues->get(1);
                            $rightBack = $rowValues->get(0);
                        @endphp
                        <tr>
                            @foreach ([$leftBack, $rightBack] as $item)
                                @if ($item !== null)
                                    @php
                                        $member = $item['member'];
                                        $memberNameUpper = \Illuminate\Support\Str::upper($member->name);
                                    @endphp
                                    <td class="grid-cell">
                                        <div class="card-box">
                                            <div class="card-back">
                                                <div class="back-header">
                                                    {{ \Illuminate\Support\Str::upper($brandName) }} &bull; KARTU ANGGOTA PERPUSTAKAAN
                                                </div>
                                                <div class="accent-stripe"></div>

                                                <div class="back-body">
                                                    <div class="back-summary">
                                                        <strong>{{ $memberNameUpper }}</strong> ({{ $member->member_code }})
                                                        @if ($member->class_name)
                                                            &bull; {{ $member->class_name }} {{ $member->academic_year ? "({$member->academic_year})" : '' }}
                                                        @endif
                                                    </div>

                                                    <div class="rules-title">Tata Tertib Pemegang Kartu</div>
                                                    <div class="rules">
                                                        1. Kartu wajib dibawa saat meminjam atau mengembalikan koleksi.<br />
                                                        2. Kartu bersifat pribadi dan tidak dapat dipindahtangankan.<br />
                                                        3. Pemegang kartu bertanggung jawab penuh atas seluruh pinjaman.<br />
                                                        4. Segera lapor ke petugas apabila kartu hilang atau rusak.
                                                    </div>

                                                    @if (! empty($branding['address']) || ! empty($branding['phone']))
                                                        <div class="back-footer">
                                                            {{ collect([$branding['address'] ?? null, $branding['phone'] ?? null])->filter()->implode(' • ') }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                @else
                                    <td class="grid-cell"></td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            </div>
        @endforeach
    </body>
</html>
