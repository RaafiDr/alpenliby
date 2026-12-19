<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <style>
            body {
                font-family: DejaVu Sans, sans-serif;
                font-size: 8.5pt;
                color: #0f172a;
            }
            h1 {
                font-size: 13pt;
                margin: 0 0 2pt 0;
                color: {{ $branding['theme_text_hex'] ?? '#0f172a' }};
            }
            .brand-header {
                border-bottom: 1.5pt solid {{ $branding['theme_hex'] ?? '#4f46e5' }};
                padding-bottom: 6pt;
                margin-bottom: 8pt;
            }
            .brand-sub {
                font-size: 7.5pt;
                color: #475569;
            }
            .meta {
                font-size: 8pt;
                color: #475569;
                margin-bottom: 8pt;
            }
            .summary {
                margin-bottom: 10pt;
                font-size: 8pt;
            }
            .summary span {
                display: inline-block;
                margin-right: 12pt;
                padding: 3pt 6pt;
                background: #f1f5f9;
                border: 0.5pt solid #cbd5e1;
            }
            table {
                width: 100%;
                border-collapse: collapse;
            }
            th, td {
                border: 0.5pt solid #cbd5e1;
                padding: 4pt 5pt;
                text-align: left;
                font-size: 8pt;
            }
            th {
                background-color: #f1f5f9;
            }
        </style>
    </head>
    <body>
        <div class="brand-header">
            <table style="border: none;">
                <tr>
                    @if (!empty($branding['logo_data_uri']))
                        <td style="border: none; padding: 0 8pt 0 0; width: 32pt; vertical-align: middle;">
                            <img src="{{ $branding['logo_data_uri'] }}" alt="Logo" style="width: 28pt; height: 28pt; object-fit: contain;" />
                        </td>
                    @endif
                    <td style="border: none; padding: 0; vertical-align: middle;">
                        <h1>{{ $branding['name'] ?? config('app.name', 'Alpenliby') }} — {{ $report['title'] }}</h1>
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
            Periode: {{ $report['start_date'] }} s.d. {{ $report['end_date'] }} &bull; Dicetak: {{ now()->format('d/m/Y H:i') }}
        </div>

        <div class="summary">
            @foreach ($report['summary'] as $label => $value)
                <span><strong>{{ $label }}:</strong> {{ $value }}</span>
            @endforeach
        </div>

        <table>
            <thead>
                <tr>
                    @foreach ($report['headings'] as $heading)
                        <th>{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($report['headings']) }}">Tidak ada data pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </body>
</html>
