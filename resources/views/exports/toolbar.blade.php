<header style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:16px 5%;border-bottom:1px solid;font:14px/1.5 Arial,sans-serif">
    <div>
        <strong>{{ $label }} preview</strong><br>
        {{ $report->range }} · {{ count($report->totals) }} {{ count($report->totals) === 1 ? 'person' : 'people' }}
        <div>{{ $preview === 'xlsx' ? 'Select a sheet below to review its contents.' : 'Page breaks and spacing may vary in the file.' }}</div>
    </div>
    <form action="{{ route('logbook.export') }}" method="post">
        @csrf
        @foreach($options as $key=>$value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <button style="background:black;color:white;border:1px solid black;cursor:pointer;padding:12px 18px;font-weight:bold">Download {{ $label }}</button>
    </form>
</header>
