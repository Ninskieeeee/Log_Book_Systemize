<x-app-layout>
    <div class="mx-auto max-w-7xl space-y-5 px-4 py-8 text-blue-950 sm:px-6">
        @if(!auth()->user()->password_changed_at)
            <p role="status" class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950">You are using the default password. Please change it in <a class="font-bold underline" href="{{ route('profile.edit') }}#update_password_current_password">Account Settings</a>.</p>
        @endif
        <a class="inline-block font-semibold underline" href="{{ route('period.edit') }}">Work Period Settings</a>
        <h1 class="text-2xl font-bold">Attendance overview</h1>
        <p class="text-sm text-slate-600">Select a name for daily hours. Leave, excuse and absence counts show distinct dates per category.</p>
        <div tabindex="0" role="region" aria-label="User summaries" class="overflow-x-auto rounded-xl bg-white shadow-sm">
            <table class="w-full whitespace-nowrap text-left text-sm tabular-nums">
                <thead class="bg-rose-50 text-rose-800"><tr>
                    @foreach(['Name','Required','Rendered','Remaining','Progress','Leave','Excuse','Absent','Holidays / Non-working days'] as $heading)
                        <th class="p-4">{{ $heading }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y">
                    @forelse($people as $person)
                        @php($summary = $totals[$person->id])
                        <tr class="hover:bg-slate-50">
                            <th class="p-4">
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
                        <tr><td colspan="9" class="p-6 text-center">No registered users.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $people->links() }}
    </div>
</x-app-layout>
