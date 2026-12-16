@if($events = $calendar->events($day))
<tr><td colspan="6" class="font-sans text-sm">
    @foreach($events as $event)
        <div x-data class="text-left">
            <button type="button" @click="$refs.info.showModal()" @class(['w-full px-5 py-3 font-bold',
                'bg-rose-100 text-rose-900'=>$event->type==='holiday',
                'bg-slate-200 text-slate-800'=>$event->type==='non_working',
                'bg-amber-100 text-amber-900'=>$event->type==='suspension',
                'bg-teal-100 text-teal-900'=>$event->type==='special_event'])>
                {{ $event->label() }} {{ $event->allow_voluntary_work ? '· Voluntary work allowed' : '' }}
            </button>
            <dialog x-ref="info" id="calendar-{{ $day }}-{{ $event->applies_to }}" aria-label="Calendar details" class="w-[94%] max-w-md space-y-4 rounded-xl p-6 text-blue-950 backdrop:bg-blue-950/50">
                <h2 class="break-words text-lg font-bold">{{ $event->label() }}</h2>
                <p>{{ $day }} · {{ $event->allow_voluntary_work ? 'Voluntary work allowed' : 'Closed' }}</p>
                <p class="whitespace-pre-wrap break-words">{{ $event->description }}</p>
                <button @click="$refs.info.close()" class="rounded-lg bg-blue-950 px-4 py-2 text-white">Close</button>
            </dialog>
        </div>
    @endforeach
</td></tr>
@endif
