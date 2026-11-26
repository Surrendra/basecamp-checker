@props(['name' => 'mountain'])
@php
    $paths = [
        'mountain' => 'm3 20 7-14 4 8 3-5 4 11H3Zm5-10 2 3 2-3',
        'dashboard' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M16 3a4 4 0 0 1 0 8 M22 21v-2a4 4 0 0 0-3-3.87 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
        'shield' => 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z m-4-11 3 3 5-5',
        'key' => 'M15 7a4 4 0 1 1-2 7l-8 8H2v-3l2-2v-3h3l3-3a4 4 0 0 1 5-4Z',
        'camp' => 'm3 20 9-17 9 17H3Z m5 0 4-7 4 7 M12 3V1',
        'assignment' => 'M9 5H5v16h14V5h-4 M9 3h6v4H9z m-1 10 2 2 5-5 M8 18h8',
        'menu' => 'M4 6h16 M4 12h16 M4 18h16',
        'close' => 'm6 6 12 12 M18 6 6 18',
        'chevron' => 'm9 5 7 7-7 7',
        'down' => 'm6 9 6 6 6-6',
        'logout' => 'M9 5H4v14h5 M14 8l4 4-4 4 M8 12h12',
        'download' => 'M12 3v12 m-5-5 5 5 5-5 M4 16v5h16v-5',
        'upload' => 'M12 16V3 m-5 5 5-5 5 5 M4 16v5h16v-5',
        'plus' => 'M12 5v14 M5 12h14',
        'search' => 'M21 21l-5-5 M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
        'filter' => 'M4 7h16 M7 12h10 M10 17h4',
        'edit' => 'm16 3 5 5-12 12-6 1 1-6L16 3Z M14 5l5 5',
        'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
        'check' => 'm5 12 4 4L19 6',
        'info' => 'M12 11v6 M12 7h.01 M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',
        'more' => 'M5 12h.01 M12 12h.01 M19 12h.01',
        'leaf' => 'M20 4C8 2 2 8 5 16s17 4 15-12Z M5 20 16 9',
        'panel' => 'M3 4h18v16H3z M9 4v16',
    ];
@endphp
<svg
    {{ $attributes->class(['size-5 shrink-0']) }}
    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65"
    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
>
    <path d="{{ $paths[$name] ?? $paths['mountain'] }}" />
</svg>
