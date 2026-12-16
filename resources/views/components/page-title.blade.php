@props(['status'=>null])
@php
    $page = match ($status ?? request()->route()?->getName()) {
        403 => 'Logbook - Access Denied',
        404 => 'Logbook - Page Not Found',
        'login' => 'Logbook Log In',
        'register' => 'Logbook Sign Up',
        'password.request' => 'Logbook Forgot Password',
        'password.reset' => 'Logbook Reset Password',
        'password.confirm' => 'Logbook Confirm Password',
        'verification.notice' => 'Logbook Verify Email',
        'dashboard', 'admin.dashboard' => 'Logbook Dashboard - '.auth()->user()->accountLabel(),
        'logbook' => 'Logbook - Records',
        'hours' => 'Logbook - My Hours',
        'profile.edit' => 'Logbook - Account Settings',
        'admin.users' => 'Logbook Admin - Users',
        'admin.summary' => 'Logbook Admin - User Summary',
        'calendar.index' => 'Logbook Admin - Calendar Adjustments',
        'period.edit' => 'Logbook Admin - Work Period',
        'admin.audit' => 'Logbook Admin - Audit Log',
        default => 'Logbook',
    };
@endphp
<title>{{ $page }} | {{ config('app.name') }}</title>
<link rel="icon" href="{{ asset('logbook.svg') }}" type="image/svg+xml">
