<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-page-title :status="$status" />
    <script>
        try {
            const savedTheme = localStorage.getItem('logbook-theme') || 'system';
            const dark = savedTheme === 'dark'
                || (savedTheme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        } catch (_) {}
    </script>
    @vite('resources/css/app.css')
</head>
<body class="grid min-h-screen place-items-center bg-slate-50 px-6 text-blue-950">
    <main class="max-w-md rounded-xl border-t-4 border-rose-400 bg-white p-8 text-center shadow-lg">
        <x-application-logo class="mx-auto mb-5 w-14" />
        <p class="font-bold text-rose-700">{{ $status }}</p>
        <h1 class="my-3 text-2xl font-bold">{{ $status===403 ? 'Access Denied' : 'Page Not Found' }}</h1>
        <a class="underline" href="{{ url('/') }}">Return to Digital Logbook</a>
    </main>
</body>
</html>
