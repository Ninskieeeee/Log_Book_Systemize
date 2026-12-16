<x-app-layout>
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 text-blue-950 sm:px-6">
        <x-filters>
        <form method="post" action="{{ route('admin.users.filter') }}" class="flex flex-wrap items-center gap-3" >
            @csrf
            <input class="min-w-0 flex-1 rounded-lg border-slate-300" type="search" name="search" aria-label="Search by name or email" placeholder="Name or email" maxlength="255" value="{{ $search }}">
            <button class="rounded-lg bg-blue-950 px-4 py-2 text-white">Search</button>
            <a href="{{ route('admin.users') }}" class="underline">Clear</a>
        </form>
        </x-filters>
        @if(session('notice'))<p data-toast role="status" class="text-emerald-800">{{ session('notice') }}</p>@endif
        @if($errors->any())<p role="alert" class="text-rose-700">{{ $errors->first() }}</p>@endif
        <ul class="admin-list">
            <li class="list-heading"><span>Account</span><span>Actions</span></li>
            @forelse($people as $person)
                @php($action = $person->is_active ? 'deactivate' : 'activate')
                <li class="person-item" x-data>
                    <div class="min-w-0 break-words">
                        <a class="font-semibold underline" href="{{ route('admin.summary',$person) }}">{{ $person->name }}</a> <span class="text-sm text-slate-600">{{ $person->accountLabel() }}</span>
                        <span @class(['ml-2 rounded-full px-2 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-800'=>$person->is_active, 'bg-rose-50 text-rose-800'=>!$person->is_active])>{{ $person->is_active ? 'Active' : 'Inactive' }}</span>
                        <p class="mt-1 text-sm text-slate-600">{{ $person->email }}</p>
                    </div>
                    <x-row-actions :label="'Actions for '.$person->name">
                        <button class="rounded-lg border px-3 py-2" @click="$refs.period.showModal()">Work period</button>
                        <dialog x-ref="period" aria-label="Edit work period" @close="$el.querySelector('form').reset()" class="w-[94%] max-w-lg rounded-xl p-6 text-blue-950 backdrop:bg-blue-950/50">
                            <x-work-period-form :person="$person" />
                        </dialog>
                        <button class="rounded-lg border px-3 py-2" @click="$refs.emailEdit.showModal()">Edit email</button>
                        <button class="rounded-lg border px-3 py-2" @click="$refs.reset.showModal()">Reset password</button>
                        <button class="rounded-lg border px-3 py-2" @click="$refs.status.showModal()">{{ $person->is_active ? 'Deactivate' : 'Reactivate' }}</button>
                    </x-row-actions>
                    @foreach(['emailEdit'=>'Edit email','reset'=>'Reset password','status'=>$person->is_active ? 'Deactivate account' : 'Reactivate account'] as $ref=>$title)
                        <dialog x-ref="{{ $ref }}" aria-label="{{ $title }}" @close="$el.querySelector('form').reset()" class="w-[94%] max-w-md rounded-xl p-6 text-blue-950 backdrop:bg-blue-950/50">
                            <form x-data="{deleting:false,busy:false}" x-ref="entry" @submit.prevent="$refs.confirmation.showModal()" method="post" action="{{ route('admin.users.update',$person) }}" class="space-y-4">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="{{ match($ref) { 'reset'=>'reset','emailEdit'=>'email',default=>$action } }}">
                                <h2 class="text-xl font-bold">{{ $title }}</h2>
                                <p class="break-words">{{ $person->name }} · {{ $person->email }}</p>
                                <x-confirm-dialog summary="{{ $title }} · {{ $person->name }}" />
                                @if($ref === 'emailEdit')
                                    <label class="block">New email
                                        <input type="email" name="email" required maxlength="255" value="{{ $person->email }}" class="mt-1 w-full rounded-lg border-slate-300">
                                    </label>
                                @elseif($ref === 'reset')
                                    @foreach(['password'=>'New password','password_confirmation'=>'Confirm new password'] as $field=>$label)
                                        <div>
                                            <label for="{{ $field }}-{{ $person->id }}">{{ $label }}</label>
                                            <x-password-input id="{{ $field }}-{{ $person->id }}" name="{{ $field }}" autocomplete="new-password" minlength="8" required />
                                        </div>
                                    @endforeach
                                @endif
                                @if($ref !== 'status' || $person->is_active)
                                    <p class="text-sm text-slate-600">This signs the user out and invalidates existing password reset links. Attendance history stays intact.</p>
                                @endif
                                <div class="flex justify-end gap-4">
                                    <button type="button" @click="$el.closest('dialog').close()">Cancel</button>
                                    <button type="submit" class="rounded-lg bg-blue-950 px-4 py-2 text-white">{{ $title }}</button>
                                </div>
                            </form>
                        </dialog>
                    @endforeach
                </li>
            @empty
                <li><x-empty-state message="No matching accounts." :href="route('admin.users')" action="Clear search"/></li>
            @endforelse
        </ul>
        {{ $people->links() }}
    </div>
</x-app-layout>
