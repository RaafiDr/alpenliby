<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <style>
            @page { margin: 1.5mm; }
            body {
                font-family: DejaVu Sans, sans-serif;
                margin: 0;
                padding: 0;
                color: #111827;
            }
            .label {
                width: 100%;
                border: 0.9pt solid #111827;
                box-sizing: border-box;
                page-break-after: always;
                background: #ffffff;
            }
            .label:last-child {
                page-break-after: auto;
            }
            table.layout {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
            }
            .barcode-cell {
                width: 34%;
                border-right: 0.6pt solid #111827;
                vertical-align: middle;
                text-align: center;
                padding: 1.5mm 1.2mm;
            }
            .qr-img {
                width: 18mm;
                height: 18mm;
                display: block;
                margin: 0 auto;
            }
            .qr-text {
                font-family: DejaVu Sans Mono, monospace;
                font-size: 5.5pt;
                font-weight: bold;
                color: #111827;
                margin-top: 1mm;
                letter-spacing: 0.2pt;
            }
            .right-cell {
                width: 66%;
                vertical-align: top;
                padding: 0;
            }
            table.header-table {
                width: 100%;
                border-collapse: collapse;
                border-bottom: 0.8pt solid #111827;
            }
            .header-text-cell {
                vertical-align: middle;
                text-align: center;
                padding: 1.2mm 1mm 1mm 1.5mm;
            }
            .header-line {
                font-family: DejaVu Serif, Georgia, serif;
                font-size: 6.2pt;
                font-weight: bold;
                line-height: 1.18;
                text-transform: uppercase;
                color: #111827;
            }
            .logo-cell {
                width: 11mm;
                vertical-align: middle;
                text-align: center;
                padding: 1mm 1.2mm 1mm 0.5mm;
            }
            .logo-img {
                width: 9.5mm;
                height: 9.5mm;
                object-fit: contain;
                display: block;
                margin: 0 auto;
            }
            .call-box {
                text-align: center;
                padding: 1.4mm 1mm 1.2mm 1mm;
            }
            .call-number {
                font-size: 9pt;
                font-weight: bold;
                line-height: 1.15;
                color: #111827;
            }
            .author-code {
                font-size: 8.5pt;
                font-weight: bold;
                line-height: 1.15;
                letter-spacing: 0.5pt;
                color: #111827;
                margin-top: 0.4mm;
            }
            .title-initial {
                font-size: 8.5pt;
                font-weight: bold;
                line-height: 1.15;
                color: #111827;
                margin-top: 0.2mm;
            }
            .bottom-strip {
                height: 3.4mm;
                background-color: #5c1d24;
                border-top: 0.6pt solid #111827;
                width: 100%;
            }
        </style>
    </head>
    <body>
        @foreach ($items as $item)
            @php
                $copy = $item['copy'];
                $book = $copy->book;

                $classification = trim((string) ($book?->call_number ?? ''));
                $classificationDisplay = $classification !== '' ? $classification : '-';

                $authorLetters = preg_replace('/[^A-Za-z]/', '', trim((string) ($book?->author ?? ''))) ?? '';
                $authorCode = $authorLetters !== '' ? strtoupper(substr($authorLetters, 0, 3)) : '-';

                $titleLetters = preg_replace('/[^A-Za-z]/', '', trim((string) ($book?->title ?? ''))) ?? '';
                $titleInitial = $titleLetters !== '' ? strtolower(substr($titleLetters, 0, 1)) : '-';
            @endphp
            <div class="label">
                <table class="layout">
                    <tr>
                        {{-- Left Column (Green-circled area): Book QR Code --}}
                        <td class="barcode-cell">
                            <img class="qr-img" src="{{ $item['qrUri'] }}" alt="QR Code" />
                            <div class="qr-text">{{ $copy->barcode }}</div>
                        </td>

                        {{-- Right Column: Header + Logo (right) on top, Call Number block on bottom --}}
                        <td class="right-cell">
                            <table class="header-table">
                                <tr>
                                    <td class="header-text-cell">
                                        <div class="header-line">PERPUSTAKAAN</div>
                                        <div class="header-line">SMA ISLAM AL-AZHAR 5</div>
                                        <div class="header-line">CIREBON</div>
                                    </td>
                                    @if (! empty($logoUri))
                                        <td class="logo-cell">
                                            <img class="logo-img" src="{{ $logoUri }}" alt="Logo" />
                                        </td>
                                    @endif
                                </tr>
                            </table>

                            <div class="call-box">
                                <div class="call-number">{{ $classificationDisplay }}</div>
                                <div class="author-code">{{ $authorCode }}</div>
                                <div class="title-initial">{{ $titleInitial }}</div>
                            </div>
                        </td>
                    </tr>
                </table>
                <div class="bottom-strip"></div>
            </div>
        @endforeach
    </body>
</html>
