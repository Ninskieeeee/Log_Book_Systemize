<x-app-layout>
    <div data-work-calendar="{{ json_encode($calendar->picker()) }}" class="space-y-4 mx-auto max-w-7xl px-3 py-7 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-sm text-slate-600">Manila time · {{ now()->format('D, M j, Y') }}</span>
        </div>
        @if(!$min)
            <p class="rounded-xl bg-amber-50 p-5 text-amber-950">{{ \App\Services\WorkPeriodService::NOTICE }}</p>
            @if(auth()->user()->role==='admin')<a href="{{ route('period.edit') }}" class="mt-4 inline-block underline">Work Period Settings</a>@endif
        @elseif(isset($invalidRange))
            <p>No dates within the work period. <a href="{{ route('logbook') }}" class="underline">Reset filters</a></p>
        @else
        <p class="mb-4 font-semibold text-blue-950">{{ $periods->label($viewer,'(no end date)') }}</p>
        @include('logbook.downloads')
        @if(session('notice'))<p data-toast role="status" class="mb-4 text-emerald-800">{{ session('notice') }}</p>@endif
        @if(!old('date') && $errors->any())<p role="alert" class="mb-4 text-rose-700">{{ $errors->first() }}</p>@endif
        <x-filters>
        <form method="post" action="{{ route('logbook.filter') }}"  class="grid grid-cols-2 items-end gap-3 text-sm font-semibold text-slate-700 lg:grid-cols-[1fr_1fr_2fr_auto_auto]">
            @csrf
            @foreach(['from'=>$start,'to'=>$end] as $key=>$limit)
                <label class="min-w-0">{{ ucfirst($key) }}
                    <input type="date" min="{{ $min }}" max="{{ $max }}" name="{{ $key }}" value="{{ $limit->toDateString() }}" class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
                </label>
            @endforeach
            <label class="col-span-2 lg:col-span-1">Name
                <input type="search" name="name" placeholder="Search by full or partial name" value="{{ $search }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            </label>
            <button class="rounded-lg bg-blue-950 px-5 py-2.5 text-white">Apply filters</button>
            <a class="px-3 py-2.5 text-center" href="{{ route('logbook') }}">Reset</a>
        </form>
        </x-filters>
        <p class="mb-3 text-xs text-slate-600">Date picker markings · <span class="text-rose-700">Red for closed dates</span> · <span class="text-amber-800">Amber for partial closures</span></p>
        @if($people->isEmpty())
            <x-empty-state message="No matching users." :href="route('logbook')" />
        @else
            <div x-data="{table:false}" :class="table && 'table-mode'" class="notebook">
            <div class="mb-3 flex items-center justify-between sm:hidden">
                <h2>Daily records</h2>
                <x-button small variant="secondary" @click="table=!table" x-bind:aria-pressed="table" x-text="table?'Card view':'Table view'">Table view</x-button>
            </div>
            <div class="ledger-window overflow-x-auto rounded-xl border border-slate-300 bg-white" tabindex="0" role="region" aria-label="Attendance by date">
                <table class="ledger w-full min-w-[900px] border-collapse text-center">
                    <thead class="bg-rose-50 text-xs font-bold tracking-widest text-rose-700">
                        <tr>
                            @foreach(['DATE','NAME','A.M. IN','A.M. OUT','P.M. IN','P.M. OUT'] as $title)
                                <th scope="col" class="px-4 py-4">{{ $title }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    @foreach($days as $day)
                    <tbody class="text-xl text-blue-950" data-day="{{ date('D, M j, Y',strtotime($day)) }}">
                            @unless($loop->first)<tr aria-hidden="true"><td colspan="6" class="h-4 bg-blue-50/50"></td></tr>@endunless
                            @php $blocked = $calendar->blocked($day); @endphp
                            @include('logbook.calendar-banner')
                            @foreach($people as $person)
                                @php
                                    $record = $records[$day][$person->id] ?? null;
                                    $outside=$periods->error($person,$day);
                                    $own = !$outside &&  auth()->user()->can('manageRow', [\App\Models\AttendanceRecord::class,$person]);
                                    $hasDayEntry = false;
                                    if ($own && $day <= today()->toDateString() && count($blocked) < 2) {
                                        foreach (['am', 'pm'] as $half) {
                                            if (isset($blocked[$half])) continue;
                                            $status = $record?->{$half.'_status'} ?? 'present';
                                            if ($status !== 'present' || ($record?->{$half.'_in'} && $record?->{$half.'_out'})) {
                                                $hasDayEntry = true;
                                                break;
                                            }
                                        }
                                    }
                                @endphp
                                <tr @class(['person-row','bg-blue-50/50'=>$own,'bg-slate-100 text-slate-500'=>(bool)$outside])>
                                    <td class="w-36">{{ $loop->first ? date('m/d/Y', strtotime($day)) : '' }}</td>
                                    <th scope="row" class="px-4 text-left font-normal">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="min-w-0 break-words">{{ $person->name }}</span>
                                            @if($outside)
                                                <x-badge>{{ $record ? 'Outside work period' : (!$periods->effectiveStart($person) || $day < $periods->effectiveStart($person) ? 'Not started' : 'Period ended') }}</x-badge>
                                            @elseif($calendar->flagged($record))<span class="font-sans text-xs text-amber-800">Logged on non-working day</span>@endif
                                            @if($own && $day <= today()->toDateString() && count($blocked) < 2 && !$hasDayEntry)
                                                <span role="status" class="shrink-0 rounded-full bg-amber-100 px-2 py-1 font-sans text-xs font-semibold text-amber-900">Time entry needed</span>
                                            @endif
                                            @if($own && count($blocked)<2)<x-time-modal :blocked="$blocked" :day="$day" :record="$record" />@endif
                                        </div>
                                    </th>
                                    @foreach(['am','pm'] as $half)
                                        @if($outside)
                                            <td class="w-28">–</td><td class="w-28">–</td>
                                        @elseif(isset($blocked[$half]))
                                            @foreach(['in','out'] as $part)
                                                <td x-data class="w-28"><button type="button" class="w-full py-2" aria-label="View {{ $blocked[$half]->title }}" @click="document.getElementById('calendar-{{ $day }}-{{ $blocked[$half]->applies_to }}').showModal()">–</button></td>
                                            @endforeach
                                        @else
                                        <x-logbook-half :half="$half" :record="$record" :day="$day" :person="$person" :own="$own" />
                                        @endif
                                    @endforeach
                                </tr>
                            @endforeach
                    </tbody>
                    @endforeach
                </table>
            </div>
            </div>
            <div class="mt-5">{{ $days->links() }}</div>
        @endif
        @endif
    </div>
</x-app-layout>
