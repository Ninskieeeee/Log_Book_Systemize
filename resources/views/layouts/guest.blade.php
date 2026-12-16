<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-page-title />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center py-8 px-4 bg-slate-50" style="background-image:repeating-linear-gradient(transparent 0 31px,#dce6f2 31px 32px)">
            <div>
                <a href="/" class="flex items-center gap-3 text-2xl font-bold tracking-tight text-blue-950">
                    <x-application-logo class="w-12 h-12" /> Digital Logbook
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-7 bg-white shadow-lg border-t-4 border-rose-400 rounded-xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
