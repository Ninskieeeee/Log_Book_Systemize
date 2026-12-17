<x-app-layout>
    @php
        $types = \App\Models\CalendarAdjustment::TYPES;
        $parts = \App\Models\CalendarAdjustment::PARTS;
    @endphp
    <div class="mx-auto max-w-6xl space-y-5 px-4 py-8 text-blue-950" data-work-calendar="{{ json_encode($calendar->picker()) }}">
        <p data-toast data-calendar-saved hidden role="status">Calendar updated.</p>
        <header class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-slate-600">Select a date to review holidays, closures and make-up workdays.</p>
            @include('admin.calendar-form',['mode'=>'create','item'=>null])
        </header>
        <x-month-calendar :calendar="$calendar" admin />
        @include('admin.calendar-form',['mode'=>'weekdays','item'=>null])
        <x-filters>
        <form method="post" action="{{ route('calendar.index.filter') }}" class="calendar-form grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-[1fr_1fr_2fr_auto_auto] items-end">
            @csrf
            <label>Month<input type="month" name="month" value="{{ request('month') }}"></label>
            <label>Type<select name="type"><option value="">All types</option>
                @foreach($types as $key=>$title)<option value="{{ $key }}" @selected(request('type')===$key)>{{ $title }}</option>@endforeach
            </select></label>
            <label>Search<input name="search" value="{{ $search }}" placeholder="Title or description"></label>
            <button class="rounded-lg bg-blue-950 px-5 py-2.5 text-white">Filter</button>
            <a class="p-2 text-center underline" href="{{ route('calendar.index') }}">Clear</a>
        </form>
        </x-filters>
        @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
        <h2>Calendar entries</h2>
        <div class="divide-y rounded-xl bg-white shadow-sm">
            @forelse($events as $event)
                <article class="flex flex-wrap items-center gap-4 p-5">
                    <time class="font-semibold">{{ $event->date }}</time>
                    <div class="min-w-0 flex-auto break-words sm:basis-1/2">
                        <h2 class="font-bold">{{ $event->title }}</h2>
                        <p class="text-sm text-slate-600">{{ $types[$event->type] }} · {{ $parts[$event->applies_to] }} · {{ $event->allow_voluntary_work ? 'Voluntary work' : 'Closed' }}</p>
                    </div>
                    @include('admin.calendar-form',['mode'=>'edit','item'=>$event])
                    @include('admin.calendar-form',['mode'=>'delete','item'=>$event])
                </article>
            @empty
                <x-empty-state message="No adjustments match these filters." :href="route('calendar.index')" action="Clear filters" />
            @endforelse
        </div>
        {{ $events->links() }}
    </div>
</x-app-layout>
