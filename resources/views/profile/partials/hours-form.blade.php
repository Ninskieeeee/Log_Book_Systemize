<form method="post" action="{{ route('profile.update') }}" x-data="{deleting:false,busy:false}" x-ref="entry"
    @submit.prevent="$refs.confirmation.showModal()" class="space-y-4">
    @csrf
    @method('patch')
    <input type="hidden" name="name" value="{{ $user->name }}">
    <input type="hidden" name="email" value="{{ $user->email }}">
            <div>
                <x-input-label for="required_hours" value="Required working hours to accomplish" />
                <x-text-input x-ref="hours" id="required_hours" name="required_hours" type="number" min="1" max="4294967295"
                    class="mt-1 block w-full" :value="old('required_hours', $user->required_hours)" required />
                <x-input-error class="mt-2" :messages="$errors->get('required_hours')" />
            </div>

    <x-confirm-dialog summary="Update your required hours." />
    <x-primary-button>Save</x-primary-button>
</form>
