@extends('layouts.auth')
@section('title', __('auth.login'))
@section('login_page')
    <main class="login-shell">
        <aside class="login-story" aria-labelledby="login-story-title">
            <a href="/" class="relative z-10 inline-flex items-center gap-3 text-lg font-semibold tracking-tight text-white">
                <img src="{{ Vite::asset('resources/images/basecamp-logo.png') }}" alt="" width="44" height="44"
                    class="size-11 shrink-0 rounded-full object-contain ring-1 ring-white/25">
                {{ __('common.application') }}
            </a>
            <div class="relative z-10 my-auto max-w-md py-16">
                <p class="mb-5 text-xs font-medium uppercase tracking-[0.22em] text-[#d5c39f]">{{ __('auth.workspace_label') }}</p>
                <h2 id="login-story-title" class="text-4xl font-medium leading-[1.15] tracking-tight xl:text-5xl">{{ __('auth.story_title') }}</h2>
                <p class="mt-6 max-w-sm text-sm leading-7 text-white/75">{{ __('auth.story_description') }}</p>
            </div>
            <svg class="login-landscape" viewBox="0 0 800 500" fill="none" aria-hidden="true" preserveAspectRatio="xMidYMax slice">
                <circle cx="610" cy="110" r="48" fill="#c5a46d" opacity=".6" />
                <path d="M-100 500 270 100 470 340 610 195 900 500Z" fill="#668574" opacity=".38" />
                <path d="m180 198 90-98 91 109-57-22-34-45-40 53Z" fill="#d8e3d6" opacity=".4" />
                <path d="M-100 500 150 310 300 405 480 255 900 500Z" fill="#365e4c" />
                <path d="M-100 500 140 410 360 470 650 340 900 500Z" fill="#183b2e" />
                <path d="M425 500c-90-24-104-43-39-61s118-36 144-66" stroke="#c5a46d" stroke-width="2" stroke-dasharray="5 9" opacity=".6" />
            </svg>
            <p class="relative z-10 flex items-center gap-2 text-xs text-white/65"><x-admin.icon name="leaf" class="size-4" />{{ __('common.tagline') }}</p>
        </aside>
        <div class="login-main">
            <header class="flex items-center justify-between gap-4">
                <a href="/" class="flex items-center gap-2 font-semibold text-forest lg:invisible">
                    <img src="{{ Vite::asset('resources/images/basecamp-logo.png') }}" alt="" width="32" height="32"
                        class="size-8 shrink-0 rounded-full object-contain">
                    AkuMendaki
                </a>
                <x-admin.language-switcher />
            </header>
            <section class="mx-auto flex w-full max-w-[400px] flex-1 flex-col justify-center py-12 sm:py-16" aria-labelledby="login-title">
                <span class="mb-7 flex size-12 items-center justify-center rounded-2xl border border-line bg-canvas text-forest"><x-admin.icon name="key" class="size-6" /></span>
                <p class="eyebrow mb-3">{{ __('auth.workspace_label') }}</p>
                <h1 id="login-title" class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('auth.login_heading') }}</h1>
                <p class="mb-8 mt-3 leading-6 text-sage">{{ __('auth.login_description') }}</p>
                <x-admin.feedback />
                <form method="POST" action="{{ route('login.store') }}" class="space-y-5" x-data="{ busy: false }" @submit="busy = true" :aria-busy="busy">
                    @csrf
                    <x-admin.input name="email" :label="__('auth.email')" type="email" required autocomplete="username" placeholder="nama@email.com" />
                    <div>
                        <x-admin.input name="password" :label="__('auth.password')" type="password" required autocomplete="current-password" />
                        <div class="mt-2 text-right"><a class="text-sm font-medium text-forest underline-offset-4 hover:underline" href="{{ route('password.request') }}">{{ __('auth.forgot_password') }}</a></div>
                    </div>
                    <button type="submit" class="button min-h-12 w-full" :disabled="busy">
                        <span x-text="busy ? @js(__('auth.signing_in')) : @js(__('auth.login'))">{{ __('auth.login') }}</span>
                        <x-admin.icon name="chevron" class="size-4" />
                    </button>
                </form>
                <p class="mt-7 flex items-center justify-center gap-2 border-t border-line pt-6 text-xs leading-5 text-sage"><x-admin.icon name="shield" class="size-4" />{{ __('auth.staff_access') }}</p>
            </section>
            <footer class="text-center text-xs leading-5 text-sage">{{ __('common.application') }} <span aria-hidden="true" class="mx-1">·</span> {{ __('common.tagline') }}</footer>
        </div>
    </main>
@endsection
