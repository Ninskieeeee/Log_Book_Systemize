<x-app-layout>
    <div class="account space-y-6">
        @foreach([
            ['Profile Information','Manage your name and sign-in email.','update-profile-information'],
            ['Update Password','Choose a new password of at least 8 characters.','update-password'],
            ['Required Hours','Set your total working hours goal.','hours'],
            ['Delete Account','Permanently remove your account.','delete-user'],
        ] as [$title,$description,$form])
            @continue($form==='hours' && $user->role!=='user')
            <section class="grid items-start gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] lg:gap-8">
                <div class="lg:pt-4">
                    <h2>{{ $title }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $description }}</p>
                </div>
                <x-card class="min-w-0">
                    @include('profile.partials.'.$form.'-form')
                </x-card>
            </section>
        @endforeach
    </div>
</x-app-layout>
