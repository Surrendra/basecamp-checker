@extends('layouts.auth')
@section('title', __('auth.reset_title'))
@section('content')
    <p class="mb-5 text-sm leading-relaxed text-sage">{{ __('auth.reset_description') }}</p>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-admin.input name="email" :label="__('auth.email')" type="email" required autocomplete="email" />
        <button class="button w-full" :disabled="busy"
            x-text="busy ? @js(__('common.sending')) : @js(__('auth.send_link'))">{{ __('auth.send_link') }}</button>
        <a class="block text-sm font-medium text-forest" href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a>
    </form>
@endsection
