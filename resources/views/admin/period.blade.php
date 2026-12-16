<x-app-layout>
    <div class="mx-auto max-w-3xl space-y-5 px-4 py-8 text-blue-950">
        <h1 class="text-2xl font-bold">Work Period Settings</h1>
        <p>These dates apply to everyone unless you set individual dates in <a class="underline" href="{{ route('admin.users') }}">Users</a>. Both dates are inclusive.</p>
        @if(session('notice'))<p role="status" class="text-emerald-800">{{ session('notice') }}</p>@endif
        <div class="rounded-xl bg-white p-6 shadow-sm">
            <x-work-period-form :settings="$settings" />
        </div>
    </div>
</x-app-layout>
