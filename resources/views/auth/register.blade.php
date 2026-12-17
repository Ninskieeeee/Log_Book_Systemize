<x-guest-layout>
    <x-page-header title="Create your account" class="auth-signup-head mb-4">
        <x-theme-toggle />
    </x-page-header>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="required_hours" value="Required working hours to accomplish" />
            <x-text-input id="required_hours" name="required_hours" type="number" min="1" max="4294967295" step="1" required :value="old('required_hours', 480)" class="block mt-1 w-full" />
            <x-input-error :messages="$errors->get('required_hours')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-password-input id="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-password-input id="password_confirmation"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6">
            <x-primary-button class="w-full justify-center">
                {{ __('Register') }}
            </x-primary-button>
            <p class="mt-4 text-center text-sm text-gray-600">
                {{ __('Already have an account?') }}
                <a class="inline-flex items-center gap-1 font-semibold text-navy underline" href="{{ route('login') }}">
                    <x-icon name="back" class="h-4 w-4" />
                    {{ __('Back to log in') }}
                </a>
            </p>
        </div>
    </form>
</x-guest-layout>
