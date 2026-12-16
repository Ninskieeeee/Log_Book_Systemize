<x-app-layout>
    <div class="mx-auto max-w-4xl space-y-5 px-4 py-8 text-blue-950">
        <x-month-calendar :calendar="app(\App\Services\WorkCalendar::class)" />
        <h2>Workday requests</h2>
        <p class="text-slate-600">Request a date to close and a currently closed date to open as a make-up workday. Both dates must be in the same Monday–Sunday week. The shared calendar changes only after an administrator approves.</p>
        @if(session('notice'))<p data-toast role="status" class="text-emerald-800">{{ session('notice') }}</p>@endif
        @if($errors->any())<p role="alert" class="text-rose-700">{{ $errors->first() }}</p>@endif

        <form method="POST" action="{{ route('workday-requests.store') }}" class="space-y-4 rounded-xl bg-white p-6 shadow-sm">
            @csrf
            <label class="block">Date to make non-working (close)
                <input type="date" name="close_date" value="{{ old('close_date') }}" required class="mt-1 block w-full rounded-lg border-slate-300">
            </label>
            <label class="block">Date to open as a workday
                <input type="date" name="open_date" value="{{ old('open_date') }}" required class="mt-1 block w-full rounded-lg border-slate-300">
            </label>
            <label class="block">Reason for the change
                <textarea name="reason" rows="3" maxlength="1000" required class="mt-1 block w-full rounded-lg border-slate-300">{{ old('reason') }}</textarea>
            </label>
            <p class="text-sm text-slate-600">For example, request Monday off and ask to work on a closed Friday instead. Existing attendance is kept; if attendance exists on the date being closed, the administrator decides whether those hours count.</p>
            <button class="rounded-lg bg-blue-950 px-4 py-2 text-white">Send request</button>
        </form>

        <section class="space-y-3">
            <h2 class="text-xl font-bold">Your requests</h2>
            <div class="divide-y rounded-xl bg-white shadow-sm">
                @forelse($changes as $change)
                    <article class="space-y-2 p-5">
                        <p><strong>Close:</strong> {{ $change->close_date }} · <strong>Open:</strong> {{ $change->open_date }}</p>
                        <p class="whitespace-pre-wrap text-slate-700">{{ $change->reason }}</p>
                        <p class="text-sm">Status: <strong>{{ ucfirst($change->status) }}</strong>
                            @if($change->reviewer) · Reviewed by {{ $change->reviewer->name }} @endif
                            @if($change->reviewed_at) · {{ $change->reviewed_at->format('M j, Y g:i A') }} @endif
                        </p>
                    </article>
                @empty
                    <x-empty-state message="You have not submitted any workday change requests." :href="route('logbook')" action="Open logbook" />
                @endforelse
            </div>
            {{ $changes->links() }}
        </section>
    </div>
</x-app-layout>
