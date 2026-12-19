<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <style>
            body {
                font-family: DejaVu Sans, sans-serif;
                font-size: 9pt;
                color: #111827;
            }
            h1 {
                font-size: 13pt;
                margin: 0 0 2pt 0;
                color: {{ $branding['theme_text_hex'] ?? '#111827' }};
            }
            .brand-header {
                border-bottom: 1.5pt solid {{ $branding['theme_hex'] ?? '#4f46e5' }};
                padding-bottom: 6pt;
                margin-bottom: 8pt;
            }
            .brand-sub {
                font-size: 8pt;
                color: #475569;
            }
            .meta {
                font-size: 8.5pt;
                color: #475569;
                margin-bottom: 10pt;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 8pt;
            }
            th, td {
                border: 0.5pt solid #cbd5e1;
                padding: 5pt 6pt;
                text-align: left;
                font-size: 8.5pt;
            }
            th {
                background-color: #f1f5f9;
            }
            .footer {
                margin-top: 14pt;
                font-size: 8pt;
                color: #475569;
            }
        </style>
    </head>
    <body>
        <div class="brand-header">
            <table style="margin-top: 0; border: none;">
                <tr>
                    @if (!empty($branding['logo_data_uri']))
                        <td style="border: none; padding: 0 8pt 0 0; width: 32pt; vertical-align: middle;">
                            <img src="{{ $branding['logo_data_uri'] }}" alt="Logo" style="width: 28pt; height: 28pt; object-fit: contain;" />
                        </td>
                    @endif
                    <td style="border: none; padding: 0; vertical-align: middle;">
                        <h1>{{ $branding['name'] ?? config('app.name', 'Alpenliby') }} — Bukti Peminjaman #{{ $loan->id }}</h1>
                        @if (!empty($branding['subtitle']) || !empty($branding['address']) || !empty($branding['phone']))
                            <div class="brand-sub">
                                {{ collect([$branding['subtitle'] ?? null, $branding['address'] ?? null, $branding['phone'] ?? null])->filter()->implode(' • ') }}
                            </div>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
        <div class="meta">
            Anggota: <strong>{{ $loan->member?->name }}</strong> ({{ $loan->member?->member_code }})<br />
            Tanggal Pinjam: {{ $loan->loan_date?->format('d/m/Y') }} &bull; Petugas: {{ $loan->user?->name }}
        </div>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Barcode</th>
                    <th>Judul Buku</th>
                    <th>Jatuh Tempo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($loan->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->copy?->barcode }}</td>
                        <td>{{ $item->copy?->book?->title }}</td>
                        <td><strong>{{ $item->due_date?->format('d/m/Y') }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="footer">
            Harap mengembalikan buku paling lambat pada tanggal jatuh tempo di atas. Denda keterlambatan dihitung per hari buka perpustakaan.
        </div>
    </body>
</html>
