<?php

namespace App\Services\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class Workbook implements WithMultipleSheets
{
    public function __construct(private LogbookReport $report) {}

    public function sheets(): array
    {
        $r = $this->report;
        $sheets = [new ReportSheet('Logbook', LogbookReport::HEADINGS, $r->rows, [16, 36, 14, 14, 14, 14], $r->period)];
        if ($r->includeReasons) {
            $sheets[] = new ReportSheet('Leave - Excuse Reasons', LogbookReport::REASONS, $r->reasons, [16, 28, 10, 14, 75]);
        }
        $sheets[] = new ReportSheet('Hours Summary', LogbookReport::TOTALS, $r->totals, [36, 24]);

        $sheets[] = new ReportSheet('Holidays - Non-working days', LogbookReport::HOLIDAYS, $r->holidays, [16, 24, 42, 18]);

        return $sheets;
    }
}
