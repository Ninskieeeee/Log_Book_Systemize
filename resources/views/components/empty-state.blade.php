@props(['message','href'=>null,'action'=>'Reset filters'])
<div class="space-y-2 p-4 text-center font-sans text-sm text-slate-600">
    <x-icon name="book" class="mx-auto" /><p>{{ $message }}</p>
    @if($href)<a href="{{ $href }}" class="ui-button border">{{ $action }}</a>@endif
</div>
