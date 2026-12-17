<x-app-layout>
    <div class="mx-auto max-w-7xl space-y-5 px-4 py-8 text-blue-950 sm:px-6">
        @if(!auth()->user()->password_changed_at)
            <p role="status" class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950">You are using the default password. Please change it in <a class="font-bold underline" href="{{ route('profile.edit') }}#update_password_current_password">Account Settings</a>.</p>
        @endif
        <div class="stats">
            <x-stat-card label="Users" :value="$people->total()" caption="All accounts" icon="users"/>
            @foreach(['required'=>'Required hours','rendered'=>'Rendered hours','remaining'=>'Remaining hours'] as $key=>$title)
                <x-stat-card :label="$title" :value="\App\Services\HoursCalculator::format($totals->sum($key))" caption="Users on this page" :icon="$key==='rendered'?'check':'clock'"/>
            @endforeach
        </div>
        <section x-data="{query:''}">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2>Attendance overview</h2>
                <p class="text-xs text-slate-600">Select a name for daily hours and downloads.</p>
            </div>
            <input type="search" x-model="query" placeholder="Search this page" aria-label="Search users on this page" class="sm:ml-auto">
            <a class="ui-button w-full bg-navy text-white sm:w-auto" href="{{ route('period.edit') }}">Work Period Settings</a>
        </div>
        <x-table-wrapper label="User summaries" class="roster">
            <table class="w-full whitespace-nowrap text-left text-sm tabular-nums">
                <thead class="bg-rose-50 text-rose-800"><tr>
                    @foreach(['Name','Required','Rendered','Remaining','Progress','Leave','Excuse','Absent','Holidays / Non-working days'] as $heading)
                        <th class="p-4">{{ $heading }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y">
                    @forelse($people as $person)
                        @php($summary = $totals[$person->id])
                        <tr class="hover:bg-slate-50" data-person="{{ $person->name }} {{ $person->email }}" x-show="$el.dataset.person.toLowerCase().includes(query.trim().toLowerCase())">
                            <th class="p-4">
                                <span class="person-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($person->name,0,1)) }}</span>
                                <a href="{{ route('admin.summary',$person) }}" class="underline">{{ $person->name }}</a> · {{ $person->accountLabel() }}
                                <span class="block text-xs font-normal text-slate-600">{{ $person->email }}</span>
                                <span class="block text-xs font-normal">{{ $summary['from'] ?? 'Not set' }} to {{ $summary['end'] ?? 'Open' }}</span>
                            </th>
                            @foreach(['required','rendered','remaining'] as $key)
                                <td class="p-4">{{ \App\Services\HoursCalculator::format($summary[$key]) }}</td>
                            @endforeach
                            <td class="p-4"><x-hours-progress :value="$summary['progress']" /></td>

                            @foreach($summary['counts'] as $count)<td class="p-4">{{ $count }}</td>@endforeach
                            <td class="p-4">{{ $summary['closed'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="p-6 text-center"><x-empty-state message="No registered users." :href="route('admin.users')" action="View users" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-table-wrapper>
        <p class="p-4" x-cloak x-show="query.trim() && !Array.from($root.querySelectorAll('[data-person]')).some(row => row.dataset.person.toLowerCase().includes(query.trim().toLowerCase()))">No match on this page. Try another name or email.</p>
        </section>
        {{ $people->links() }}
    </div>
</x-app-layout>
