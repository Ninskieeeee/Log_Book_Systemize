@props(['label','value','caption','icon'=>'clock'])
<x-card class="stat">
    <div @if($icon==="check") data-rendered @endif class="flex items-center justify-between gap-1 text-slate-600"><span>{{ $label }}</span><x-icon :name="$icon" class="stat-icon text-navy" /></div>
    <p class="my-1 text-xl font-semibold tracking-tight tabular-nums lg:text-2xl">{{ $value }}</p>
    <p class="text-xs text-slate-600">{{ $caption }}</p>
</x-card>
