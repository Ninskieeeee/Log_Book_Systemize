<x-app-layout>
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 text-blue-950 sm:px-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-slate-600">{{ 'Attendance' }} · {{ $person->accountLabel() }}</p>
                <h2 class="mt-1 break-words">{{ $person->name }}</h2>
            </div>
            @if(auth()->user()->role === 'admin')
                <a class="font-semibold underline" href="{{ route('admin.dashboard') }}">All users</a>
            @else
                <a class="rounded-lg bg-blue-950 px-4 py-2 text-white" href="{{ route('logbook') }}">Open logbook</a>
            @endif
        </header>
        @if(auth()->user()->role==='admin' && $summary['from'])
            @include('logbook.downloads', ['min'=>$summary['from'],'max'=>$summary['end'],'selectedAccount'=>$person,'exportUsers'=>null])
            @if($errors->any())<p role="alert" class="text-slate-600">{{ $errors->first() }}</p>@endif
        @endif
        <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm">
            <span>Start Date <strong>{{ $summary['from'] ?? 'Not set' }}</strong></span>
            <span>End Date <strong>{{ $summary['end'] ?? 'Open' }}</strong></span>
            @if($summary['end'])<span>Days remaining in the period <strong>{{ $summary['daysLeft'] }}</strong></span>@endif
            @unless($summary['from'])<p>{{ \App\Services\WorkPeriodService::NOTICE }}</p>@endunless
        </div>
        <div class="stats">
            <x-stat-card label="Required hours" :value="$calculator::format($summary['required'])" caption="Work period goal" icon="calendar" />
            <x-stat-card label="Total hours rendered" :value="$calculator::format($summary['rendered'])" caption="Time worked" icon="check" />
            <x-stat-card label="Remaining hours" :value="$calculator::format($summary['remaining'])" caption="Until completion" />
            <x-stat-card label="Days present" :value="$summary['present']" caption="With logged hours" icon="book" />
        </div>
        <x-card class="space-y-3">
            <h2>Hours progress</h2>
            <x-hours-progress :value="$summary['progress']" />
            @if(auth()->user()->is($person))
                <a class="inline-block text-sm font-semibold underline" href="{{ route('profile.edit') }}#required_hours">Edit required hours</a>
            @endif
        </x-card>
        <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-7">
            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                @foreach(['away'=>'Days away','leave'=>'Leave','excuse'=>'Excuse','absent'=>'Absent'] as $key=>$title)
                    <div><dt class="text-sm text-slate-600">{{ $title }}</dt>
                    <dd class="text-base font-semibold">{{ $summary[$key] ?? $summary['counts'][$key] }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-4 font-semibold">Holidays / Non-working days: {{ $summary['closed'] }}</p>
            <p class="text-xs text-slate-600">Includes partial closures · Profile goal {{ $person->required_hours }} hours</p>
            <p class="mt-4 text-sm text-slate-600">Each date counts once per category. A mixed day counts as both present and away.</p>
        </section>
        <section>
            <h2 class="mb-3 text-base font-semibold">Hours per day</h2>
            <x-table-wrapper label="Hours per day" class="daily">
                <table class="w-full whitespace-nowrap text-left text-sm tabular-nums">
                    <thead class="bg-rose-50 text-rose-800"><tr>
                        @foreach(['Date','Morning','Afternoon','Total'] as $heading)<th class="p-4">{{ $heading }}</th>@endforeach
                    </tr></thead>
                    <tbody class="divide-y">
                        @forelse($days as $day)
                            @php($outside = $calculator->periods->error($person,$day->date))
                            <tr @class(['bg-slate-100 text-slate-500'=>(bool)$outside])>
                                <th class="p-4">{{ $day->date }}
                                @if($outside)<span class="block text-xs">Outside work period</span>@endif
                                @if($calculator->calendar->flagged($day))<span class="block text-xs text-amber-800">Logged on non-working day</span>@endif</th>
                                @foreach(['am','pm'] as $half)
                                    @php($status = $day->{$half.'_status'})
                                    <td class="p-4">{{ $outside || isset($calculator->calendar->blocked($day->date)[$half]) || $status === 'present' ? $calculator::format($calculator->half($day,$half,$person)) : ucfirst($status) }}</td>
                                @endforeach
                                <td class="p-4 font-bold">{{ $calculator::format($calculator->daily($day,$person)) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center"><x-empty-state message="No attendance recorded yet." :href="route('logbook')" action="Open logbook" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table-wrapper>
            <div class="mt-4">{{ $days->links() }}</div>
        </section>
    </div>
</x-app-layout>
