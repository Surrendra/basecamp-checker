@extends('layouts.admin')
@section('title', __('roles.page_title'))
@section('content')
    <x-admin.page-header :title="__('roles.title')" :description="__('roles.description')">
        <x-slot:actions>
            @can('create', App\Models\Role::class)
                <a class="button" data-modal-url="{{ route('admin.roles.create') }}" href="{{ route('admin.roles.create') }}">
                    <x-admin.icon name="plus" class="size-4" />{{ __('roles.create_role') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>
    <x-admin.remote-table resource="roles" :label="__('roles.workspace_roles')">
        <x-slot:head>
            <tr>
                <th scope="col">{{ __('roles.name') }}</th>
                <th scope="col">{{ __('roles.display_name') }}</th>
                <th scope="col">{{ __('common.type') }}</th>
                <th scope="col">{{ __('navigation.permissions') }}</th>
                <th scope="col">{{ __('common.status') }}</th>
                <th scope="col">{{ __('common.actions') }}</th>
            </tr>
        </x-slot:head>
        @foreach ($roles as $role)
            <tr>
                <td>{{ $role->name }}</td>
                <td>{{ \App\Support\UiLabels::role($role) }}</td>
                <td>{{ in_array($role->name, \App\Services\Administration\AccessManager::SYSTEM_ROLES) ? __('roles.system_role') : __('roles.custom_role') }}
                </td>
                <td>{{ $role->permissions_count }}</td>
                <td>{{ $role->is_active ? __('common.active') : __('common.disabled') }}</td>
                <td>@include('admin.partials.role-actions')</td>
            </tr>
        @endforeach
        <x-slot:pagination><x-admin.pagination :records="$roles" /></x-slot:pagination>
    </x-admin.remote-table>
    <section class="panel my-6">
        <h2 class="text-lg font-semibold">{{ __('roles.matrix') }}</h2>
        <p class="my-3 text-xs text-sage">{{ __('roles.matrix_description') }}</p>
        <label for="matrix-roles" class="text-sm font-medium">{{ __('ajax.compare_roles') }}</label>
        <select id="matrix-roles" class="field" multiple data-admin-select data-matrix-picker data-max-selections="10"
            data-options-url="{{ route('admin.options', ['resource' => 'roles', 'context' => 'matrix']) }}">
            @foreach ($matrixRoles as $role)
                <option value="{{ $role->id }}" selected>{{ \App\Support\UiLabels::role($role) }}</option>
            @endforeach
        </select>
        <p class="mt-2 text-xs text-sage">{{ __('ajax.select_role') }}</p>
    </section>
    <x-admin.remote-table resource="role-matrix" :label="__('roles.matrix')">
        <x-slot:head>
            <tr>
                <th scope="col">{{ __('permissions.permission') }}</th>
                @foreach ($matrixRoles as $role)
                    <th scope="col" data-role-id="{{ $role->id }}">{{ \App\Support\UiLabels::role($role) }}</th>
                @endforeach
            </tr>
        </x-slot:head>
    </x-admin.remote-table>
@endsection
