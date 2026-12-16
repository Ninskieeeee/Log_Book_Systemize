@props(['title','description'=>null])
<header {{ $attributes->class('page-head') }}>
    <div class="min-w-0 flex-1">
        <h1 class="truncate text-xl font-semibold tracking-tight lg:text-2xl" title="{{ $title }}">{{ $title }}</h1>
        @if($description)<p class="text-xs text-slate-600">{{ $description }}</p>@endif
    </div>
    @isset($action)<div class="page-action">{{ $action }}</div>@endisset
    {{ $slot }}
</header>
