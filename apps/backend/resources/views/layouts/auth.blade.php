<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ Vite::asset('resources/images/basecamp-logo.png') }}">
    <link rel="shortcut icon" href="/favicon.ico?v=2">
    <link rel="apple-touch-icon" href="{{ Vite::asset('resources/images/basecamp-logo.png') }}">
    <title>@yield('title') · AkuMendaki</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @hasSection('login_page')
        @yield('login_page')
    @else
    <main class="mx-auto max-w-md px-4 py-12 sm:py-20">
        <a href="/" class="mb-9 flex items-center justify-center gap-3 text-lg font-semibold text-forest">
            <img src="{{ Vite::asset('resources/images/basecamp-logo.png') }}" alt="" width="44" height="44"
                class="size-11 shrink-0 rounded-full object-contain">
            {{ __('common.application') }}
        </a>
        <div class="mb-5 flex justify-end"><x-admin.language-switcher /></div>
        <section class="panel">
            <p class="eyebrow mb-3">{{ __('auth.welcome') }}</p>
            <h1 class="mb-6 text-2xl font-semibold">@yield('title')</h1>
            <x-admin.feedback />
            @yield('content')
        </section>
        <p class="mt-6 text-center text-xs text-sage">{{ __('common.tagline') }}</p>
    </main>
    @endif
</body>

</html>
