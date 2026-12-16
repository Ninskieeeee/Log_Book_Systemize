<!doctype html>
<html lang="en">
<head>
@if(isset($preview))
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $label }} preview | Digital Logbook</title>
    <style>
        body { margin:0; }
        main { overflow-x:auto; padding:16px; }
        article { box-sizing:border-box; width:794px; margin:auto; padding:54px; border:1px solid; }
        h2 { border-top:1px solid; margin-top:32px; padding-top:24px; }
    </style>
@endif
<meta charset="utf-8">
<style>
@page { margin: 32pt; }
body { font: 9pt "DejaVu Sans"; color: #000; }
h1 { text-align: center; font-size: 18pt; }
h2 { page-break-before: always; }
h3 { page-break-after: avoid; font-size: 10pt; }
table { width: 100%; border-collapse: collapse; table-layout: fixed; }
th, td { border: .6pt solid #000; padding: 5pt 3pt; text-align: center; word-wrap: break-word; }
th { font-size: 9pt; }
.ledger td:nth-child(2), .totals td:first-child { text-align: left; }
p { word-wrap: break-word; }
</style>
</head>
<body>
@if(isset($preview))
    @include('exports.toolbar')
    <main><article @if($preview === 'docx') style="font:10pt Calibri, sans-serif" @endif>
@endif
<div style="text-align:right">DATE: {{ $report->range }}</div>
<h1>LOGBOOK</h1>
<p>{{ $report->period }}</p>
<table class="ledger">
<thead><tr>
@foreach($report::HEADINGS as $title)
<th style="width:{{ [16,36,12,12,12,12][$loop->index] }}%">{{ $title }}</th>
@endforeach
</tr></thead>
<tbody>
@foreach($report->rows as $row)
@if(count($row)===1)
<tr><th colspan="6">{{ $row[0] }}</th></tr>
@else
<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
@endif
@endforeach
</tbody>
</table>
@if($report->includeReasons)
<h2>Leave / Excuse Reasons</h2>
@forelse($report->reasons as [$date,$name,$half,$type,$reason])
<h3>{{ $date }} · {{ $name }} · {{ $half }} · {{ $type }}</h3>
<p>{!! nl2br(e($reason)) !!}</p>
@empty
<p>No reasons in this period.</p>
@endforelse
@endif
<h2>Holidays / Non-working days</h2>
@if($report->holidays)
<table><thead><tr>@foreach($report::HOLIDAYS as $title)<th>{{ $title }}</th>@endforeach</tr></thead>
<tbody>@foreach($report->holidays as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody></table>
@else
<p>No adjusted dates in this period.</p>
@endif
<h2>Hours Summary</h2>
<table class="totals">
<thead><tr>@foreach($report::TOTALS as $title)<th>{{ $title }}</th>@endforeach</tr></thead>
<tbody>@foreach($report->totals as $row)<tr><td>{{ $row[0] }}</td><td>{{ $row[1] }}</td></tr>@endforeach</tbody>
</table>
@isset($preview)</article></main>@endisset
</body>
</html>
