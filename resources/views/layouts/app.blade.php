<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-page-title />
        <script>
            try {
                document.documentElement.classList.toggle('sidebar-collapsed', localStorage.getItem('sidebar-collapsed') === '1');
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
<body class="antialiased">
    <a href="#content" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-white focus:p-4">Skip to content</a>
    @include('layouts.navigation')
    @if($errors->any())
        <p data-toast role="alert">{{ $errors->first() }}</p>
    @elseif(in_array(session("status"), ["profile-updated","password-updated"]))
        <p data-toast role="status">Changes saved.</p>
    @endif
    <main id="content" tabindex="-1" class="workspace">
        <div class="page-body">{{ $slot }}</div>
    </main>
</body>
</html>
