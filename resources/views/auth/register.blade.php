<x-guest-layout>
    <a class="auth-back" href="{{ route('login') }}"><x-icon name="back" />Back to log in</a>
    <x-page-header title="Create your account" description="It takes a minute. You can change your hours later." class="auth-signup-head mb-6">
        <x-theme-toggle />
    </x-page-header>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="auth-signup-fields">
        <div class="auth-field-wide">
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="auth-field-wide">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="auth-field-wide">
            <x-input-label for="required_hours" value="Required working hours to accomplish" />
            <div class="relative"><x-text-input id="required_hours" name="required_hours" type="number" min="1" max="4294967295" step="1" required :value="old('required_hours', 480)" class="block mt-1 w-full pr-20" />
                <span class="pointer-events-none absolute right-5 top-1/2 -translate-y-1/2 text-sm text-slate-600">hours</span>
            </div>
            <x-input-error :messages="$errors->get('required_hours')" class="mt-2" />
        </div>

        <!-- Password -->
        <div x-data="{length:0}">
            <x-input-label for="password" :value="__('Password')" />

            <x-password-input x-on:input="length=$event.target.value.length" id="password"
                            name="password"
                            required autocomplete="new-password" />

            <progress class="mt-2 block h-1 w-full" max="8" :value="length" aria-label="Minimum password length"></progress>
            <p class="mt-1 text-xs text-slate-600">At least 8 characters</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-password-input id="password_confirmation"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        </div>
        <div class="mt-6">
            <x-primary-button class="auth-submit w-full justify-center">
                {{ __('Create account') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
