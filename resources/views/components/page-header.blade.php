@props(['title','description'=>null])
<header {{ $attributes->class('page-head') }}>
    <div class="min-w-0 flex-1">
        <h1 class="truncate font-serif text-xl font-semibold tracking-tight lg:text-2xl" title="{{ $title }}">{{ $title }}</h1>
        @if($description)<p class="mt-1 text-sm text-slate-600">{{ $description }}</p>@endif
    </div>
    @isset($action)<div class="page-action">{{ $action }}</div>@endisset
    {{ $slot }}
</header>
