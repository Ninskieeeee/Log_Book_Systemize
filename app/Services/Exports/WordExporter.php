<?php

namespace App\Services\Exports;

use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WordExporter
{
    public function download(LogbookReport $report, string $name): BinaryFileResponse
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Calibri');
        $word->setDefaultFontSize(10);
        $page = $word->addSection(['paperSize' => 'A4', 'pageSizeW' => 11906, 'pageSizeH' => 16838, 'marginLeft' => 900, 'marginRight' => 900, 'marginTop' => 900, 'marginBottom' => 900]);
        $page->addText('DATE: '.$report->range, null, ['alignment' => 'right']);
        $page->addText('LOGBOOK', ['bold' => true, 'size' => 18], ['alignment' => 'center']);
        $page->addText($report->period);
        $this->table($page, LogbookReport::HEADINGS, $report->rows, [1450, 3350, 1250, 1250, 1250, 1250]);
        if ($report->includeReasons) {
            $page->addPageBreak();
            $page->addText('Leave / Excuse Reasons', ['bold' => true, 'size' => 15]);
            foreach ($report->reasons as [$date,$person,$half,$type,$reason]) {
                $page->addText(implode(' · ', [$date, $person, $half, $type]), ['bold' => true], ['keepNext' => true]);
                $page->addText($reason);
            }
            if (! $report->reasons) {
                $page->addText('No reasons in this period.');
            }
        }
        $page->addPageBreak();
        $page->addText('Holidays / Non-working days', ['bold' => true, 'size' => 15]);
        if ($report->holidays) {
            $this->table($page, LogbookReport::HOLIDAYS, $report->holidays, [1700, 2300, 4100, 1700]);
        } else {
            $page->addText('No adjusted dates in this period.');
        }
        $page->addPageBreak();
        $page->addText('Hours Summary', ['bold' => true, 'size' => 15]);
        $this->table($page, LogbookReport::TOTALS, $report->totals, [6500, 3300]);

        $path = tempnam(sys_get_temp_dir(), 'logbook-');
        $escaping = Settings::isOutputEscapingEnabled();
        try {
            Settings::setOutputEscapingEnabled(true);
            IOFactory::createWriter($word, 'Word2007')->save($path);

            return response()->download($path, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])->deleteFileAfterSend();
        } catch (\Throwable $exception) {
            unlink($path);
            throw $exception;
        } finally {
            Settings::setOutputEscapingEnabled($escaping);
        }
    }

    private function table(Section $page, array $headers, array $rows, array $widths): void
    {
        $table = $page->addTable(['borderSize' => 5, 'borderColor' => '000000', 'cellMargin' => 65]);
        foreach ([$headers, ...$rows] as $index => $row) {
            $table->addRow(null, ['tblHeader' => $index === 0]);
            if (count($row) === 1) {
                $table->addCell(array_sum($widths), ['gridSpan' => 6])->addText($row[0], ['bold' => true]);

                continue;
            }
            foreach ($row as $i => $text) {
                $table->addCell($widths[$i])->addText($text, [
                    'bold' => $index === 0,
                ], ['spaceAfter' => 0, 'alignment' => $index === 0 || ($headers === LogbookReport::HEADINGS && $i !== 1) ? 'center' : 'left']);
            }
        }
    }
}
