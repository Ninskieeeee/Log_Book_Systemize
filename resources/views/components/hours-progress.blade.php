@props(['value'])
<div class="flex min-w-36 items-center gap-3">
    <div role="progressbar" aria-label="Hours completed" aria-valuenow="{{ $value }}" class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-200">
        <div class="h-full rounded-full bg-teal-600" style="width: {{ $value }}%"></div>
    </div>
    <span class="font-bold tabular-nums">{{ $value }}%</span>
</div>
