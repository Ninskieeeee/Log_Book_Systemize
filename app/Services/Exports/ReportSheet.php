<?php

namespace App\Services\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportSheet extends StringValueBinder implements FromArray, WithCustomValueBinder, WithStyles, WithTitle
{
    public function __construct(private string $name, private array $headers, private array $rows, private array $widths, private ?string $period = null) {}

    public function title(): string
    {
        return $this->name;
    }

    public function array(): array
    {
        return $this->period ? [[$this->period], $this->headers, ...$this->rows] : [$this->headers, ...$this->rows];
    }

    public function styles(Worksheet $sheet): void
    {
        foreach ($this->widths as $i => $width) {
            $sheet->getColumnDimension(chr(65 + $i))->setWidth($width);
        }
        $header = $this->period ? 2 : 1;
        if ($this->period) {
            $sheet->mergeCells('A1:F1');
            $sheet->getStyle('A1')->getFont()->setBold(true);
        }
        foreach ($this->rows as $index => $row) {
            if (count($row) === 1) {
                $n = $index + 1 + $header;
                $sheet->mergeCells("A{$n}:F{$n}");
                $sheet->getStyle("A{$n}:F{$n}")->getFont()->setBold(true);
            }
        }
        $sheet->freezePane('A'.($header + 1));
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(1, $header);
        $sheet->getStyle($sheet->calculateWorksheetDimension())->applyFromArray([
            'font' => ['color' => ['rgb' => '000000']],
            'alignment' => ['wrapText' => true, 'vertical' => 'center'],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);
        $sheet->getStyle('A'.$header.':'.$sheet->getHighestColumn().$header)->getFont()->setBold(true);
        $sheet->setShowGridlines(false);
        $sheet->getStyle('A'.$header.':'.$sheet->getHighestColumn().$header)->getAlignment()->setHorizontal('center');
        if ($this->period && $this->rows) {
            $sheet->getStyle('C3:F'.$sheet->getHighestRow())->getAlignment()->setHorizontal('center');
        }
        $sheet->getRowDimension($header)->setRowHeight(24);
    }
}
