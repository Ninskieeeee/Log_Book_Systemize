@props(['name'])
@php
    $paths = [
        'home'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'book'=>'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14',
        'calendar'=>'M4 5h16a1 1 0 011 1v14H3V6a1 1 0 011-1ZM7 3v4m10-4v4M3 10h18M7 14h2m3 0h2m-7 3h2',
        'clock'=>'M21 12a9 9 0 11-18 0 9 9 0 0118 0ZM12 7v5l3 2',
        'users'=>'M15 20H2a6.5 6 0 0113 0ZM12 8a3.5 3.5 0 11-7 0 3.5 3.5 0 017 0Zm4-3a3 3 0 010 6m1 3a5 5 0 015 5h-4',
        'profile'=>'M16 7a4 4 0 11-8 0 4 4 0 018 0ZM4 21a8 7 0 0116 0Z',
        'swap'=>'M4 8h16l-4-4M20 16H4l4 4',
        'audit'=>'M6 4h12a2 2 0 012 2v15H4V6a2 2 0 012-2Zm3-2h6v4H9zM8 11h8m-8 5h6',
        'logout'=>'M10 4H4v16h6m-1-8h12l-4-4m4 4-4 4',
        'more'=>'M5 12h.1m6.9 0h.1m6.9 0h.1',
        'next'=>'m9 6 6 6-6 6','back'=>'m15 6-6 6 6 6','close'=>'M6 6l12 12M18 6 6 18',
        'menu'=>'M3 6h18M3 12h18M3 18h18','check'=>'M4 12l5 5L20 6',
    ];
@endphp
<svg aria-hidden="true" {{ $attributes->class('h-5 w-5 shrink-0') }} viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-linejoin="round" stroke-linecap="round" stroke-width="{{ $name==='more'?4:1.7 }}"><path d="{{ $paths[$name] }}"/></svg>
