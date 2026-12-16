<x-app-layout>
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 text-blue-950 sm:px-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-rose-700">{{ request()->routeIs('hours') ? 'My hours' : 'Hours summary' }} · {{ $person->accountLabel() }}</p>
                <h1 class="mt-1 break-words text-2xl font-bold">{{ $person->name }}</h1>
            </div>
            @if(auth()->user()->role === 'admin')
                <a class="font-semibold underline" href="{{ route('admin.dashboard') }}">All users</a>
            @else
                <a class="rounded-lg bg-blue-950 px-4 py-2 text-white" href="{{ route('logbook') }}">Open logbook</a>
            @endif
        </header>
        @if(auth()->user()->role==='admin' && $summary['from'])
            @include('logbook.downloads', ['min'=>$summary['from'],'max'=>$summary['end'],'selectedAccount'=>$person,'exportUsers'=>null])
            @if($errors->any())<p role="alert" class="text-rose-700">{{ $errors->first() }}</p>@endif
        @endif
        <div class="flex flex-wrap gap-5 rounded-xl bg-white p-5 text-sm">
            <span>Start Date <strong>{{ $summary['from'] ?? 'Not set' }}</strong></span>
            <span>End Date <strong>{{ $summary['end'] ?? 'Open' }}</strong></span>
            @if($summary['end'])<span>Days remaining in the period <strong>{{ $summary['daysLeft'] }}</strong></span>@endif
            @unless($summary['from'])<p>{{ \App\Services\WorkPeriodService::NOTICE }}</p>@endunless
        </div>
        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
            <dl class="grid gap-4 sm:grid-cols-3">
                @foreach(['required'=>'Required hours','rendered'=>'Total hours rendered','remaining'=>'Remaining hours'] as $key=>$title)
                    <div>
                        <dt class="text-sm text-slate-600">{{ $title }}</dt>
                        <dd class="text-2xl font-bold tabular-nums">{{ $calculator::format($summary[$key]) }}</dd>
                    </div>
                @endforeach
            </dl>
            <x-hours-progress :value="$summary['progress']" />
            @if(auth()->user()->is($person))
                <a class="inline-block text-sm font-semibold underline" href="{{ route('profile.edit') }}#required_hours">Edit required hours</a>
            @endif
        </section>
        <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-7">
            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-5">
                @foreach(['present'=>'Days present','away'=>'Days away','leave'=>'Leave','excuse'=>'Excuse','absent'=>'Absent'] as $key=>$title)
                    <div><dt class="text-sm text-slate-600">{{ $title }}</dt>
                    <dd class="text-xl font-bold">{{ $summary[$key] ?? $summary['counts'][$key] }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-4 font-semibold">Holidays / Non-working days: {{ $summary['closed'] }}</p>
            <p class="text-xs text-slate-600">Includes partial closures · Profile goal {{ $person->required_hours }} hours</p>
            <p class="mt-4 text-sm text-slate-600">Each date counts once per category. A mixed day counts as both present and away.</p>
        </section>
        <section>
            <h2 class="mb-3 text-xl font-bold">Hours per day</h2>
            <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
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
                            <tr><td colspan="4" class="p-6 text-center">No attendance recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $days->links() }}</div>
        </section>
    </div>
</x-app-layout>
