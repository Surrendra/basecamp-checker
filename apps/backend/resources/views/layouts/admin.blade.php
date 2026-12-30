<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#234B3C">
    <link rel="icon" type="image/png" href="{{ Vite::asset('resources/images/basecamp-logo.png') }}">
    <link rel="shortcut icon" href="/favicon.ico?v=2">
    <link rel="apple-touch-icon" href="{{ Vite::asset('resources/images/basecamp-logo.png') }}">
    <title>@yield('title', __('navigation.dashboard')) · AkuMendaki</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="admin-ui" x-data="adminShell" :class="{ 'sidebar-mini': collapsed, 'drawer-open': mobileOpen }"
    @keydown.escape.window="closeDrawer()">
    <a href="#main-content"
        class="fixed left-4 top-4 z-50 -translate-y-24 rounded-lg bg-forest p-3 text-white focus:translate-y-0">
        {{ __('common.skip_content') }}
    </a>
    <div x-cloak x-show="mobileOpen" @click="closeDrawer()" class="fixed inset-0 z-30 bg-ink/35 lg:hidden"
        aria-hidden="true"></div>
    <x-admin.sidebar />
    <div class="admin-workspace min-w-0 transition-[margin] duration-200" :inert="mobileOpen && !isDesktop">
        <header class="flex h-20 items-center justify-between gap-3 border-b border-line bg-surface px-4 sm:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" class="icon-button" @click="toggle()" aria-label="{{ __('navigation.toggle') }}"
                    aria-controls="admin-navigation" :aria-expanded="isDesktop ? !collapsed : mobileOpen">
                    <x-admin.icon name="panel" class="hidden lg:block" />
                    <x-admin.icon name="menu" class="lg:hidden" />
                </button>
                <nav aria-label="{{ __('navigation.breadcrumb') }}"
                    class="flex min-w-0 items-center gap-2 text-xs text-sage">
                    <a href="{{ route('dashboard') }}" class="hidden sm:block">{{ __('navigation.workspace') }}</a>
                    <x-admin.icon name="chevron" class="hidden size-3 sm:block" />
                    <span class="truncate font-medium text-ink" aria-current="page">@yield('title', __('navigation.dashboard'))</span>
                </nav>
            </div>
            <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-3">
                <x-admin.language-switcher />
                <div x-data="{ open: false }" class="relative shrink-0"
                    @keydown.escape.stop="open = false; $refs.trigger.focus()">
                    <button type="button" x-ref="trigger" class="flex items-center gap-2 rounded-lg p-1 sm:p-1.5"
                        @click="open = !open" :aria-expanded="open" aria-label="{{ __('navigation.account') }}">
                        <span
                            class="flex size-9 items-center justify-center rounded-full bg-forest/8 font-semibold text-forest">
                            {{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span
                            class="hidden max-w-36 truncate text-sm font-medium sm:block">{{ auth()->user()->name }}</span>
                        <x-admin.icon name="down" class="hidden size-4 text-sage sm:block" />
                    </button>
                    <div x-cloak x-show="open" @click.outside="open = false"
                        @focusout="if (!$el.contains($event.relatedTarget)) open = false"
                        class="absolute right-0 z-20 mt-3 w-60 rounded-xl border border-line bg-surface p-4 shadow-lg">
                        <p class="break-words font-semibold">{{ auth()->user()->name }}</p>
                        <p class="mt-1 break-all text-xs text-sage">{{ auth()->user()->email }}</p>
                        <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-line pt-3">
                            @csrf
                            <button class="secondary w-full"><x-admin.icon name="logout"
                                    class="size-4" />{{ __('auth.logout') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <main id="main-content" tabindex="-1" class="mx-auto min-w-0 max-w-[1440px] p-4 py-6 sm:p-8">
            <x-admin.feedback />
            @yield('content')
            <footer class="mt-10 flex flex-wrap justify-between gap-2 border-t border-line pt-5 text-xs text-sage">
                <span>{{ __('common.application') }}</span><span>{{ __('common.tagline') }}</span>
            </footer>
        </main>
    </div>
    <x-admin.interactive />
</body>

</html>
