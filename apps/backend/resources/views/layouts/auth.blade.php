<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Basecamp</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @hasSection('login_page')
        @yield('login_page')
    @else
    <main class="mx-auto max-w-md px-4 py-12 sm:py-20">
        <a href="/" class="mb-9 flex items-center justify-center gap-3 text-lg font-semibold text-forest">
            <span class="rounded-xl bg-forest p-3 text-white"><x-admin.icon name="mountain" /></span>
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
