@props(['calendar','admin'=>false])
@php
    $picker = $calendar->picker();
    $events = collect(array_keys($picker['overrides']))->mapWithKeys(fn($date) =>
        [$date => collect($calendar->events($date))->pluck('title')]);
@endphp
<section class="ui-card month" x-data="monthCalendar(@js(today()->toDateString()), @js($picker), @js($events))">
    <div class="flex items-center justify-between">
        <button class="w-11 text-xl" aria-label="Previous month" @click="move(-1)">‹</button>
        <h2 aria-live="polite" x-text="heading"></h2>
        <button class="w-11 text-xl" aria-label="Next month" @click="move(1)">›</button>
    </div>
    <div class="grid grid-cols-7 text-center">
        @foreach(['Mo','Tu','We','Th','Fr','Sa','Su'] as $weekday)
            <span class="py-2 text-xs text-slate-600">{{ $weekday }}</span>
        @endforeach
        <template x-for="d in days" :key="d.key">
            <button :style="{gridColumnStart:d.weekday}" :aria-label="d.label" :aria-current="d.key===today?'date':null"
                :class="['working','half','closed'][d.closed]" @click="selected=d.key; $refs.dayDialog.showModal()"
                x-text="d.number"></button>
        </template>
    </div>
    <details class="relative" @click.outside="$el.open=false" @keydown.escape="$el.open=false">
        <summary class="w-fit cursor-pointer py-3 font-medium">Legend</summary>
        <p class="absolute bottom-full rounded-control border bg-white p-3">Outline — Today · Underline — Half day · Strike-through — Non-working day</p>
    </details>
    <x-modal x-ref="dayDialog" aria-label="Day details">
        <h2 x-text="day.label"></h2>
        <p class="mt-2" x-text="day.titles.join(' · ')"></p>
        <div class="mt-4 flex justify-end gap-3">
            <x-button variant="ghost" @click="$refs.dayDialog.close()">Cancel</x-button>
            <x-button @click="choose()">{{ $admin?'Add adjustment':'Request a change' }}</x-button>
        </div>
    </x-modal>
</section>
