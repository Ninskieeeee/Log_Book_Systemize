<x-app-layout>
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 text-blue-950">
        <p class="text-slate-600">Approving a request closes one date and opens the other for everyone. Requests must still match the current calendar when approved.</p>
        @if(session('notice'))<p data-toast role="status" class="text-emerald-800">{{ session('notice') }}</p>@endif
        @if($errors->any())<p role="alert" class="text-rose-700">{{ $errors->first() }}</p>@endif
        <div class="admin-list">
            <div class="list-heading"><span>Request</span><span>Status</span></div>
            @forelse($changes as $change)
                <article class="request-item space-y-3 p-5">
                    <header class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="font-bold">{{ $change->requester->name }} · {{ $change->requester->accountLabel() }}</h2>
                            <p class="text-sm text-slate-600">{{ $change->requester->email }}</p>
                        </div>
                        <x-badge :tone="match($change->status){'pending'=>'warning','approved'=>'success',default=>'danger'}">{{ ucfirst($change->status) }}</x-badge>
                    </header>
                    <p><strong>Close:</strong> {{ $change->close_date }} · <strong>Open:</strong> {{ $change->open_date }}</p>
                    <p class="whitespace-pre-wrap text-slate-700">{{ $change->reason }}</p>
                    @if($change->status === 'pending')
                        <p class="text-sm text-slate-600">
                            Attendance on the date being closed: {{ $change->close_record_count }} record(s).
                            Attendance on the opened date will count as normal work.
                        </p>
                        <x-row-actions label="Review request">
                            <form method="POST" action="{{ route('workday-requests.approve', $change) }}" class="flex flex-wrap items-end gap-3">
                                @csrf
                                @if($change->close_record_count)
                                    <label class="text-sm">Count existing hours on the date being closed?
                                        <select name="decision" required class="mt-1 block rounded-lg border-slate-300">
                                            <option value="">Choose</option>
                                            <option value="exclude">No, exclude those hours</option>
                                            <option value="count">Yes, count those hours</option>
                                        </select>
                                    </label>
                                @endif
                                <button class="rounded-lg bg-blue-950 px-4 py-2 text-white">Approve and apply</button>
                            </form>
                            <form method="POST" action="{{ route('workday-requests.reject', $change) }}">
                                @csrf
                                <button class="rounded-lg border border-rose-300 px-4 py-2 text-rose-700">Reject</button>
                            </form>
                        </x-row-actions>
                    @else
                        <p class="text-sm text-slate-600">
                            Reviewed by {{ $change->reviewer?->name ?? 'an administrator' }}
                            @if($change->reviewed_at) · {{ $change->reviewed_at->format('M j, Y g:i A') }} @endif
                            @if($change->decision) · Closed-date hours: {{ $change->decision }} @endif
                        </p>
                    @endif
                </article>
            @empty
                <x-empty-state message="No workday change requests have been submitted." :href="route('calendar.index')" action="View calendar" />
            @endforelse
        </div>
        {{ $changes->links() }}
    </div>
</x-app-layout>
