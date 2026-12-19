@php
    $brandName = $branding['name'] ?? config('app.name', 'Alpenliby');
    $brandSubtitle = $branding['subtitle'] ?: 'Perpustakaan Sekolah';
    $primaryColor = $branding['theme_hex'] ?? '#0284c7';
    $darkNavy = '#0b1d3a';
    $logoUri = $branding['logo_data_uri'] ?? $fallbackLogoUri ?? null;
    $memberTypeLabel = \Illuminate\Support\Str::upper($member->memberType?->name ?? 'ANGGOTA');
    $memberNameUpper = \Illuminate\Support\Str::upper($member->name);
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <style>
            @page {
                margin: 0;
            }
            html, body {
                margin: 0;
                padding: 0;
                font-family: DejaVu Sans, sans-serif;
                color: #0f172a;
                background-color: #ffffff;
            }
            table {
                width: 100%;
                border-collapse: collapse;
            }
            .card-front {
                width: 100%;
                height: 53.5mm;
                background-color: #f8fafc;
                overflow: hidden;
            }
            .front-header {
                background-color: {{ $darkNavy }};
                color: #ffffff;
                padding: 2mm 3.4mm;
            }
            .accent-stripe {
                width: 100%;
                height: 1.1mm;
                background-color: {{ $primaryColor }};
            }
            .logo-badge {
                width: 8.8mm;
                height: 8.8mm;
                background-color: #ffffff;
                border-radius: 1.4mm;
                text-align: center;
                vertical-align: middle;
                padding: 0.7mm;
            }
            .brand-title {
                font-size: 7.4pt;
                font-weight: bold;
                color: #ffffff;
                line-height: 1.15;
                letter-spacing: 0.3pt;
            }
            .brand-sub {
                font-size: 5.3pt;
                color: #bae6fd;
                line-height: 1.2;
                margin-top: 0.4mm;
            }
            .type-badge {
                display: inline-block;
                background-color: {{ $primaryColor }};
                color: #ffffff;
                font-size: 6.2pt;
                font-weight: bold;
                letter-spacing: 0.5pt;
                padding: 1mm 2.2mm;
                border-radius: 1mm;
                text-align: center;
            }
            .front-body {
                padding: 2.4mm 3.4mm 1.8mm 3.4mm;
            }
            .photo-frame {
                width: 16.5mm;
                height: 20.5mm;
                border: 0.8pt solid {{ $primaryColor }};
                background-color: #ffffff;
                border-radius: 1.4mm;
                overflow: hidden;
            }
            .photo-initials {
                padding-top: 6.4mm;
                text-align: center;
                font-size: 11pt;
                font-weight: bold;
                color: {{ $primaryColor }};
            }
            .member-name {
                font-size: 7.8pt;
                font-weight: bold;
                color: {{ $darkNavy }};
                line-height: 1.2;
                margin-bottom: 1mm;
            }
            .code-pill {
                display: inline-block;
                font-family: DejaVu Sans Mono, monospace;
                font-size: 6.8pt;
                font-weight: bold;
                color: {{ $darkNavy }};
                background-color: #e0f2fe;
                border: 0.5pt solid #bae6fd;
                padding: 0.5mm 1.6mm;
                border-radius: 0.9mm;
                margin-bottom: 1.2mm;
            }
            .meta-line {
                font-size: 5.6pt;
                color: #334155;
                line-height: 1.35;
            }
            .meta-label {
                color: #64748b;
            }
            .front-hint {
                margin-top: 2mm;
                padding-top: 1.2mm;
                border-top: 0.5pt solid #cbd5e1;
                font-size: 5.1pt;
                color: #64748b;
                line-height: 1.3;
            }
            .qr-card {
                background-color: #ffffff;
                border: 0.7pt solid #cbd5e1;
                border-radius: 1.8mm;
                padding: 1.6mm 1.6mm 1.2mm 1.6mm;
                text-align: center;
                width: 24.5mm;
                margin-left: auto;
            }
            .qr-img {
                width: 21.5mm;
                height: 21.5mm;
                display: block;
                margin: 0 auto;
            }
            .qr-caption {
                font-size: 5pt;
                font-weight: bold;
                color: {{ $darkNavy }};
                letter-spacing: 0.4pt;
                margin-top: 0.8mm;
            }
            .card-back {
                width: 100%;
                background-color: #ffffff;
                page-break-before: always;
            }
            .back-header {
                background-color: {{ $darkNavy }};
                color: #ffffff;
                padding: 2mm 3.8mm;
                font-size: 6.6pt;
                font-weight: bold;
                letter-spacing: 0.4pt;
            }
            .back-body {
                padding: 2.4mm 3.8mm 2mm 3.8mm;
            }
            .back-summary {
                background-color: #f1f5f9;
                border-left: 1.2mm solid {{ $primaryColor }};
                padding: 1.4mm 2.2mm;
                margin-bottom: 2mm;
                font-size: 6.2pt;
                color: {{ $darkNavy }};
                line-height: 1.3;
            }
            .rules-title {
                font-size: 5.8pt;
                font-weight: bold;
                color: {{ $darkNavy }};
                text-transform: uppercase;
                letter-spacing: 0.3pt;
                margin-bottom: 1mm;
            }
            .rules {
                font-size: 5.7pt;
                color: #334155;
                line-height: 1.42;
            }
            .back-footer {
                margin-top: 2mm;
                padding-top: 1.3mm;
                border-top: 0.5pt solid #e2e8f0;
                font-size: 5.4pt;
                color: {{ $primaryColor }};
                line-height: 1.25;
            }
        </style>
    </head>
    <body>
        {{-- Halaman 1: Sisi Depan Kartu Anggota --}}
        <div class="card-front">
            <div class="front-header">
                <table>
                    <tr>
                        @if (! empty($logoUri))
                            <td style="width: 10.5mm; vertical-align: middle; padding-right: 2mm;">
                                <div class="logo-badge">
                                    <img src="{{ $logoUri }}" alt="Logo" style="width: 7.4mm; height: 7.4mm; object-fit: contain; display: block; margin: 0 auto;" />
                                </div>
                            </td>
                        @endif
                        <td style="vertical-align: middle;">
                            <div class="brand-title">{{ \Illuminate\Support\Str::upper($brandName) }}</div>
                            <div class="brand-sub">{{ \Illuminate\Support\Str::upper($brandSubtitle) }}</div>
                        </td>
                        <td style="vertical-align: middle; text-align: right; width: 22mm;">
                            <span class="type-badge">{{ $memberTypeLabel }}</span>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="accent-stripe"></div>

            <div class="front-body">
                <table>
                    <tr>
                        <td style="width: 63%; vertical-align: top; padding-right: 2.4mm;">
                            <table>
                                <tr>
                                    <td style="width: 17.5mm; vertical-align: top;">
                                        <div class="photo-frame">
                                            @if (! empty($photoUri))
                                                <img src="{{ $photoUri }}" alt="Foto Anggota" style="width: 16.5mm; height: 20.5mm; object-fit: cover; display: block;" />
                                            @else
                                                <div class="photo-initials">{{ $member->initials() }}</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td style="vertical-align: top; padding-left: 2.2mm;">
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
                                <img class="qr-img" src="{{ $qrUri }}" alt="QR Code" />
                                <div class="qr-caption">PINDAI QR ANGGOTA</div>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Halaman 2: Sisi Belakang Kartu --}}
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
    </body>
</html>
