<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <style>
            @page { margin: 2mm; }
            body {
                font-family: DejaVu Sans, sans-serif;
                margin: 0;
                padding: 0;
                font-size: 7pt;
                color: #111827;
            }
            .label {
                width: 100%;
                border: 0.5pt solid #cbd5e1;
                padding: 1.5mm;
                box-sizing: border-box;
                page-break-after: always;
            }
            .label:last-child {
                page-break-after: auto;
            }
            table {
                width: 100%;
                border-collapse: collapse;
            }
            .qr-img {
                width: 13mm;
                height: 13mm;
            }
            .code {
                font-family: DejaVu Sans Mono, monospace;
                font-size: 6.5pt;
                font-weight: bold;
                margin-top: 0.5mm;
            }
            .meta {
                font-size: 6pt;
                color: #334155;
            }
        </style>
    </head>
    <body>
        @foreach ($items as $item)
            <div class="label">
                <table>
                    <tr>
                        <td style="vertical-align: top; width: 70%;">
                            <div class="code">{{ $item['copy']->barcode }}</div>
                            <div class="meta">{{ $item['copy']->book?->call_number ?: \Illuminate\Support\Str::limit($item['copy']->book?->title, 20) }}</div>
                            <div class="meta">Rak: {{ $item['copy']->shelf?->code ?? '-' }}</div>
                        </td>
                        <td style="vertical-align: middle; text-align: right; width: 30%;">
                            <img class="qr-img" src="{{ $item['qrUri'] }}" alt="QR" />
                        </td>
                    </tr>
                </table>
            </div>
        @endforeach
    </body>
</html>
