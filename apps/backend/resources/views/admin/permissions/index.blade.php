@extends('layouts.admin')
@section('title', __('permissions.title'))
@section('content')
    <x-admin.page-header :title="__('permissions.title')" :description="__('permissions.description')">
        <x-slot:actions><x-admin.badge>{{ __('permissions.read_only') }}</x-admin.badge></x-slot:actions>
    </x-admin.page-header>
    <form class="panel mb-6" data-table-filters="permissions">
        <x-admin.select name="module" :label="__('permissions.permission')">
            <option value="">{{ __('common.search') }}</option>
            @foreach (__('permissions.modules') as $module => $label)
                <option value="{{ $module }}">{{ $label }}</option>
            @endforeach
        </x-admin.select>
        <button class="button mt-4">{{ __('common.apply') }}</button>
    </form>
    <x-admin.remote-table resource="permissions" :label="__('permissions.title')">
        <x-slot:head>
            <tr>
                <th scope="col">{{ __('permissions.permission') }}</th>
                <th scope="col">{{ __('common.type') }}</th>
                <th scope="col">{{ __('permissions.description') }}</th>
            </tr>
        </x-slot:head>
        @foreach ($permissions as $permission)
            <tr>
                <td>{{ $permission->name }}</td>
                <td>{{ \App\Support\UiLabels::module(explode('.', $permission->name)[0]) }}</td>
                <td>{{ \App\Support\UiLabels::permissionDescription($permission) }}</td>
            </tr>
        @endforeach
        <x-slot:pagination><x-admin.pagination :records="$permissions" /></x-slot:pagination>
    </x-admin.remote-table>
    <p class="mt-5 text-xs text-sage">{{ __('permissions.catalog_notice') }}</p>
@endsection
