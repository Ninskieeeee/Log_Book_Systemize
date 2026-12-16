<x-app-layout>
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 text-blue-950 sm:px-6">
        <p class="text-sm text-slate-600">Newest changes first · Manila time</p>
        <div class="admin-list">
            <div class="list-heading"><span>Activity</span><span>Time and actor</span></div>
            @forelse($logs as $log)
                @php($values = $log->new_values ?? $log->old_values)
                <details class="p-5">
                    <summary class="audit-row cursor-pointer break-words">
                        <span class="font-semibold">{{ match($log->subject_type) { \App\Models\User::class=>'Account', \App\Models\CalendarAdjustment::class=>'Calendar', \App\Models\WorkdayChangeRequest::class=>'Workday request', \App\Models\Setting::class=>'Settings', default=>'Attendance' } }} #{{ $log->subject_id }} · {{ ucfirst($log->action) }}</span>
                        <span class="ml-2">{{ $values['date'] ?? $values['name'] ?? '' }}</span>
                        <span class="mt-1 block text-sm text-slate-600">{{ $log->created_at->format('M j, Y g:i:s A') }} · {{ $log->actor?->name ?? 'Deleted account' }} {{ $log->actor?->email }}</span>
                    </summary>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach(['old_values'=>'Before','new_values'=>'After'] as $key=>$label)
                            <div class="min-w-0 rounded-lg bg-slate-50 p-4 text-sm">
                                <h2 class="mb-2 font-bold text-navy">{{ $label }}</h2>
                                <dl>
                                    @forelse($log->$key ?? [] as $field=>$value)
                                        <dt class="mt-2 font-semibold">{{ ucfirst(str_replace('_',' ',$field)) }}</dt>
                                        <dd class="whitespace-pre-wrap break-words">{{ is_array($value) ? implode(', ', array_map(fn ($item)=>is_array($item) ? json_encode($item,JSON_UNESCAPED_UNICODE) : $item,$value)) : (is_bool($value) ? ($value ? 'Yes' : 'No') : ($value ?? '–')) }}</dd>
                                    @empty
                                        <dd>No record</dd>
                                    @endforelse
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </details>
            @empty
                <x-empty-state message="No changes recorded yet." :href="route('dashboard')" action="Dashboard"/>
            @endforelse
        </div>
        {{ $logs->links() }}
    </div>
</x-app-layout>
