<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BookRegisterExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithEvents, WithHeadings, WithTitle
{
    /**
     * Exact 15 column headings matching the Buku Induk Perpustakaan template.
     *
     * @var array<int, string>
     */
    public const HEADINGS = [
        'NO',
        'NO. INDUK',
        'HARI/TANGGAL',
        'JUDUL BUKU',
        'PENGARANG',
        'KOTA TERBIT',
        'PENERBIT',
        'TAHUN TERBIT',
        'ISBN',
        'JUMLAH',
        'SUMBER',
        'HARGA',
        'BULAN',
        'NO.KLASIFIKASI',
        'DESKRIPSI',
    ];

    /**
     * @param  Collection<int, array<int, mixed>>  $rows
     */
    public function __construct(
        private readonly Collection $rows,
        private readonly string $institutionName = 'PERPUSTAKAAN SEKOLAH',
        private readonly ?int $year = null,
    ) {}

    /**
     * @return Collection<int, array<int, mixed>>
     */
    public function collection(): Collection
    {
        return $this->rows;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return self::HEADINGS;
    }

    /**
     * Place headings on row 5 to leave rows 1-3 for the Buku Induk title block.
     */
    public function startCell(): string
    {
        return 'A5';
    }

    /**
     * Get the worksheet title.
     */
    public function title(): string
    {
        $targetYear = $this->year ?? now()->year;

        return "Buku Induk {$targetYear}";
    }

    /**
     * Apply Buku Induk title block, freeze pane, borders, and Rupiah formatting.
     *
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $targetYear = $this->year ?? now()->year;
                $institution = mb_strtoupper(trim($this->institutionName) !== '' ? trim($this->institutionName) : 'PERPUSTAKAAN SEKOLAH');

                $sheet->mergeCells('A1:O1');
                $sheet->mergeCells('A2:O2');
                $sheet->mergeCells('A3:O3');

                $sheet->setCellValue('A1', 'BUKU INDUK PERPUSTAKAAN');
                $sheet->setCellValue('A2', $institution);
                $sheet->setCellValue('A3', "TAHUN {$targetYear}");

                $sheet->getStyle('A1:O3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(11);

                $sheet->getStyle('A5:O5')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E2E8F0'],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '94A3B8'],
                        ],
                    ],
                ]);
                $sheet->getRowDimension(5)->setRowHeight(24);

                $lastRow = max(5, 5 + $this->rows->count());
                if ($lastRow > 5) {
                    $sheet->getStyle("A6:O{$lastRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);

                    $sheet->getStyle("A6:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("H6:J{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("N6:N{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("I6:I{$lastRow}")->getNumberFormat()->setFormatCode('@');
                    $sheet->getStyle("L6:L{$lastRow}")
                        ->getNumberFormat()
                        ->setFormatCode('_-"Rp"* #,##0_-;-"Rp"* #,##0_-;_-"Rp"* "-"??_-;_-@_-');
                }

                $sheet->freezePane('A6');
            },
        ];
    }
}
