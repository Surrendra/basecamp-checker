@extends('layouts.auth')
@section('title', __('auth.login'))
@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="space-y-5" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-admin.input name="email" :label="__('auth.email')" type="email" required autocomplete="username" />
        <x-admin.input name="password" :label="__('auth.password')" type="password" required autocomplete="current-password" />
        <button class="button w-full" :disabled="busy"
            x-text="busy ? @js(__('auth.signing_in')) : @js(__('auth.login'))">{{ __('auth.login') }}</button>
        <a class="block text-sm font-medium text-forest"
            href="{{ route('password.request') }}">{{ __('auth.forgot_password') }}</a>
    </form>
@endsection
