<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExportRequest;
use App\Models\User;
use App\Services\Exports\LogbookReport;
use App\Services\Exports\WordExporter;
use App\Services\Exports\Workbook;
use App\Services\HoursCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function __invoke(ExportRequest $request, HoursCalculator $hours): Response
    {
        $options = $request->validated();
        $id = match ($options['scope']) {
            'mine' => $request->user()->id,
            'selected' => (int) $options['user_id'],
            'all' => null,
        };
        $viewer = $options['scope'] === 'selected' ? User::where('role', 'user')->findOrFail($id) : $request->user();
        $start = $hours->periods->effectiveStart($viewer);
        $end = $hours->periods->effectiveEnd($viewer);
        $options['from'] ??= $start;
        $options['to'] ??= min($end ?? '9999-12-31', today()->toDateString());
        if (! $options['from'] || $options['from'] > $options['to']) {
            throw ValidationException::withMessages(['from' => 'Select a valid range after the work period starts.']);
        }
        $report = new LogbookReport($options, $id, $request->boolean('reasons', true), $hours, $viewer);
        if ($request->has('preview')) {
            $preview = $options['format'];
            $label = ['pdf' => 'PDF', 'docx' => 'Word (.docx)', 'xlsx' => 'Excel (.xlsx)'][$preview];
            $view = $preview === 'xlsx' ? 'exports.sheets' : 'exports.pdf';

            return response()->view($view, compact('preview', 'report', 'options', 'label'))
                ->header('Cache-Control', 'private, no-store');
        }
        $name = "logbook-{$options['from']}-{$options['to']}.{$options['format']}";
        $response = match ($options['format']) {
            'pdf' => Pdf::loadView('exports.pdf', compact('report'))->setPaper('a4')->download($name),
            'docx' => (new WordExporter)->download($report, $name),
            'xlsx' => Excel::download(new Workbook($report), $name),
        };
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
