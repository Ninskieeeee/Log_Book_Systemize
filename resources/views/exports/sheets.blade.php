<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Excel preview | Digital Logbook</title>
    <style>
        body { margin:0; font:14px/1.5 Calibri,Arial,sans-serif; color:black; background:white; }
        main { margin:24px 5%; }
        summary { cursor:pointer; padding:12px 0; font-weight:bold; }
        details { border-top:1px solid; }
        div.sheet { overflow:auto; max-height:60vh; margin-bottom:24px; }
        table { border-collapse:collapse; width:100%; min-width:800px; }
        td { padding:6px 10px; border:1px solid; overflow-wrap:anywhere; white-space:pre-wrap; }
        .heading { text-align:center; font-weight:bold; }
        .merged { font-weight:bold; }
    </style>
</head>
<body>
@include('exports.toolbar')
<main>
    @foreach((new \App\Services\Exports\Workbook($report))->sheets() as $sheet)
        <details @if($loop->first) open @endif>
            <summary>{{ $sheet->title() }}</summary>
            <div class="sheet">
                <table aria-label="{{ $sheet->title() }}">
                    @foreach($sheet->array() as $row)
                        <tr @class(['heading'=>$loop->iteration === ($sheet->title() === 'Logbook' ? 2 : 1)])>
                            @foreach($row as $cell)
                                <td @if(count($row) === 1) colspan="6" class="merged" @endif>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            </div>
        </details>
    @endforeach
</main>
</body>
</html>
