@props(['label','icon','route'=>null,'active'=>false,'count'=>0])
<{{ $route?'a':'button' }} @if($route) href="{{ route($route) }}" @else type="button" @endif
    @if($active) aria-current="page" @endif title="{{ $label }}" aria-label="{{ $label }}" {{ $attributes->class('nav-item') }}>
    <x-icon :name="$icon" /><span>{{ $label }}</span>
    @if($count)<span class="ml-auto rounded-full bg-navy px-2 text-xs text-white">{{ $count }}</span>@endif
</{{ $route?'a':'button' }}>
