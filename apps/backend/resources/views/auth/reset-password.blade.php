@extends('layouts.auth')
@section('title', __('auth.choose_password'))
@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-admin.input name="email" :label="__('auth.email')" type="email" :value="$email" required autocomplete="username" />
        <x-admin.input name="password" :label="__('auth.new_password')" type="password" required autocomplete="new-password"
            :hint="__('auth.password_hint')" />
        <x-admin.input name="password_confirmation" :label="__('auth.confirm_password')" type="password" required
            autocomplete="new-password" />
        <button class="button w-full" :disabled="busy"
            x-text="busy ? @js(__('common.saving')) : @js(__('auth.reset_password'))">{{ __('auth.reset_password') }}</button>
    </form>
@endsection
