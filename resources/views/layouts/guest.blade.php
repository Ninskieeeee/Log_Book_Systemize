<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-page-title />
        <script>
            try {
                const savedTheme = localStorage.getItem('logbook-theme') || 'system';
                const dark = savedTheme === 'dark'
                    || (savedTheme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            } catch (_) {}
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="guest antialiased">
        @php($signup = request()->routeIs('register'))
        <div class="auth-shell">
            <aside class="auth-page" aria-label="Digital Logbook introduction">
                <a href="/" class="auth-brand"><x-application-logo class="h-9 w-9" />Digital Logbook</a>
                <section class="auth-sheet" aria-hidden="true">
                    <div class="auth-holes"><i></i><i></i><i></i><i></i></div>
                    <h2>{{ $signup ? 'Your first week' : 'Today' }}</h2>
                    @foreach(($signup ? [
                        'Day 1'=>'Orientation and workspace setup', 'Day 2'=>'Shadowed the team, 8 hrs logged',
                        'Day 3'=>'First task completed', 'Day 4'=>'Weekly summary submitted',
                    ] : [
                        '08:15'=>'Shift started, equipment checked', '10:40'=>'Visitor sign-in, front desk',
                        '13:05'=>'Maintenance request closed', '16:30'=>'End-of-day report filed',
                    ]) as $time=>$entry)
                        <div class="auth-entry"><span>{{ $time }}</span><span>{{ $entry }}</span></div>
                    @endforeach
                    <div class="auth-progress"><span></span></div>
                </section>
                <p class="auth-tagline">
                    {{ $signup ? 'Set your hours once. Log the rest as you go.' : 'Every entry, in order and on the record.' }}
                    <small>{{ $signup ? 'Create your account, set a working-hours goal, and let your logbook keep count.' : 'Pick up where you left off. Your logs stay time-stamped, searchable and ready on any device.' }}</small>
                </p>
            </aside>
            <main class="auth-main">
                <section class="auth-card">{{ $slot }}</section>
            </main>
        </div>
    </body>
</html>
