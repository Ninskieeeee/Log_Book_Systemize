<x-app-layout>
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 text-blue-950 sm:px-6">
        <h1 class="text-2xl font-bold">Audit log</h1>
        <p class="text-sm text-slate-600">Newest changes first · Manila time</p>
        <div class="divide-y rounded-xl bg-white shadow-sm">
            @forelse($logs as $log)
                @php($values = $log->new_values ?? $log->old_values)
                <details class="p-5">
                    <summary class="cursor-pointer break-words">
                        <span class="font-semibold">{{ match($log->subject_type) { \App\Models\User::class=>'Account', \App\Models\CalendarAdjustment::class=>'Calendar', \App\Models\WorkdayChangeRequest::class=>'Workday request', \App\Models\Setting::class=>'Settings', default=>'Attendance' } }} #{{ $log->subject_id }} · {{ ucfirst($log->action) }}</span>
                        <span class="ml-2">{{ $values['date'] ?? $values['name'] ?? '' }}</span>
                        <span class="mt-1 block text-sm text-slate-600">{{ $log->created_at->format('M j, Y g:i:s A') }} · {{ $log->actor?->name ?? 'Deleted account' }} {{ $log->actor?->email }}</span>
                    </summary>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach(['old_values'=>'Before','new_values'=>'After'] as $key=>$label)
                            <div class="min-w-0 rounded-lg bg-slate-50 p-4 text-sm">
                                <h2 class="mb-2 font-bold text-rose-700">{{ $label }}</h2>
                                <dl>
                                    @forelse($log->$key ?? [] as $field=>$value)
                                        <dt class="mt-2 font-semibold">{{ ucfirst(str_replace('_',' ',$field)) }}</dt>
                                        <dd class="whitespace-pre-wrap break-words">{{ is_array($value) ? implode(', ', $value) : (is_bool($value) ? ($value ? 'Yes' : 'No') : ($value ?? '–')) }}</dd>
                                    @empty
                                        <dd>No record</dd>
                                    @endforelse
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </details>
            @empty
                <p class="p-5">No changes recorded yet.</p>
            @endforelse
        </div>
        {{ $logs->links() }}
    </div>
</x-app-layout>
