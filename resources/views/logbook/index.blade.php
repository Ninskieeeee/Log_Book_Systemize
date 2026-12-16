<x-app-layout>
    <div data-work-calendar="{{ json_encode($calendar->picker()) }}" class="mx-auto max-w-7xl px-3 py-7 sm:px-6 lg:px-8">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-3xl font-bold tracking-tight text-blue-950">Logbook</h1>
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
        @if(session('notice'))<p role="status" class="mb-4 text-emerald-800">{{ session('notice') }}</p>@endif
        @if(!old('date') && $errors->any())<p role="alert" class="mb-4 text-rose-700">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('logbook.filter') }}"  class="mb-6 grid grid-cols-2 items-end gap-3 text-sm font-semibold text-slate-700 lg:grid-cols-[1fr_1fr_2fr_auto_auto]">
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
        <p class="mb-3 text-xs text-slate-600">Date picker markings · <span class="text-rose-700">Red for closed dates</span> · <span class="text-amber-800">Amber for partial closures</span></p>
        @if($people->isEmpty())
            <p class="rounded-xl bg-white p-8 text-center">No matching users.</p>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-300 bg-[#fffefa] shadow-sm" tabindex="0" role="region" aria-label="Attendance by date">
                <table class="ledger w-full min-w-[900px] border-collapse text-center">
                    <thead class="bg-rose-50 text-xs font-bold tracking-widest text-rose-700">
                        <tr>
                            @foreach(['DATE','NAME','A.M. IN','A.M. OUT','P.M. IN','P.M. OUT'] as $title)
                                <th scope="col" class="px-4 py-4">{{ $title }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="text-xl text-blue-950">
                        @foreach($days as $day)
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
                                <tr @class(['bg-amber-50'=>$own,'bg-slate-100 text-slate-500'=>(bool)$outside])>
                                    <td class="w-36">{{ $loop->first ? date('m/d/Y', strtotime($day)) : '' }}</td>
                                    <th scope="row" class="px-4 text-left font-normal">
                                        <div class="flex items-center justify-between gap-4">
                                            <span class="min-w-32 break-words">{{ $person->name }}</span>
                                            @if($outside)
                                                <span class="font-sans text-xs">{{ $record ? 'Outside work period' : (!$periods->effectiveStart($person) || $day < $periods->effectiveStart($person) ? 'Not started' : 'Period ended') }}</span>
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
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-5">{{ $days->links() }}</div>
        @endif
        @endif
    </div>
</x-app-layout>
