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
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="guest antialiased">
        <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center gap-6 px-4 py-8">
            <a href="/" class="flex items-center justify-center gap-2 text-lg font-semibold">
                <x-application-logo class="h-10 w-10" /> Digital Logbook
            </a>
            <x-card>{{ $slot }}</x-card>
        </main>
    </body>
</html>
