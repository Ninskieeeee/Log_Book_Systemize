@props(['side'=>false])
@php
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/u',trim($user->name)))->take(2)->map(fn ($part)=>mb_strtoupper(mb_substr($part,0,1)))->join('');
@endphp
<div class="relative" x-data="{menu:false}" @click.outside="menu=false" @keydown.escape="menu=false; $refs.toggle.focus()" @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) menu=false">
    <button type="button" x-ref="toggle" @click="menu=!menu" :aria-expanded="menu" aria-label="Account menu for {{ $user->name }}" class="flex min-h-11 w-full items-center justify-center gap-2 rounded-control p-1 text-left hover:bg-gray-50">
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-navy text-sm font-semibold text-white">{{ $initials }}</span>
        @if($side)
            <span class="rail-label min-w-0 flex-1"><strong class="block truncate font-semibold">{{ $user->name }}</strong><span class="text-xs text-slate-600">{{ $user->accountLabel() }}</span></span>
            <x-icon name="more" class="rail-label" />
        @endif
    </button>
    <div x-show="menu" x-cloak class="absolute z-50 account-pop w-64 rounded-card border bg-white p-2 {{ $side?'bottom-full left-0 mb-2':'right-0 top-full mt-1' }}">
        <p class="border-b p-2 text-xs text-slate-600">{{ $user->name }} · {{ $user->accountLabel() }}</p>
        @include('layouts.account-links')
    </div>
</div>
