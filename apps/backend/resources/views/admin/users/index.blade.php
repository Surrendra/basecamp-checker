@extends('layouts.admin')
@section('title', __('navigation.users'))
@section('content')
    <x-admin.page-header :title="__('navigation.users')" :description="__('users.description')">
        <x-slot:actions>
            @can('users.create')
                <a class="button" data-modal-url="{{ route('admin.users.create') }}" href="{{ route('admin.users.create') }}">
                    <x-admin.icon name="plus" class="size-4" />{{ __('users.add_user') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>
    <form method="GET" class="panel mb-6" data-table-filters="users">
        <div class="grid items-start gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-admin.input name="search" :label="__('users.search')" :value="request('search')" :placeholder="__('users.search_placeholder')" />
            <x-admin.select name="status" :label="__('common.status')">
                <option value="">{{ __('users.all_statuses') }}</option>
                @foreach (['active', 'inactive'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('common.' . $status) }}</option>
                @endforeach
            </x-admin.select>
            <x-admin.select name="role" :label="__('users.role')" data-admin-select :data-options-url="route('admin.options', ['resource' => 'roles', 'context' => 'filter'])">
                <option value="">{{ __('users.all_roles') }}</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}" @selected(request('role') == $role->id)>
                        {{ \App\Support\UiLabels::role($role) }}</option>
                @endforeach
            </x-admin.select>
            <x-admin.select name="sort" :label="__('users.sort_by')">
                @foreach (['name' => __('common.name'), 'email' => __('auth.email'), 'created_at' => __('users.created_date')] as $sort => $label)
                    <option value="{{ $sort }}" @selected(request('sort') === $sort)>{{ $label }}</option>
                @endforeach
            </x-admin.select>
            <x-admin.select name="direction" :label="__('users.order')">
                <option value="asc">{{ __('users.ascending') }}</option>
                <option value="desc" @selected(request('direction') === 'desc')>{{ __('users.descending') }}</option>
            </x-admin.select>
            <div class="flex items-end gap-3 pt-7">
                <button class="button">{{ __('common.apply') }}</button>
                <a class="secondary" href="{{ route('admin.users.index') }}">{{ __('common.reset') }}</a>
            </div>
        </div>
    </form>
    <x-admin.remote-table resource="users" :label="__('users.members')">
        <x-slot:head>
            <tr>
                <th scope="col">{{ __('users.user') }}</th>
                <th scope="col">{{ __('auth.email') }}</th>
                <th scope="col">{{ __('navigation.roles') }}</th>
                <th scope="col">{{ __('users.assigned_scope') }}</th>
                <th scope="col">{{ __('common.status') }}</th>
                <th scope="col">{{ __('common.actions') }}</th>
            </tr>
        </x-slot:head>
        @foreach ($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->roles->map(fn($role) => \App\Support\UiLabels::role($role))->implode(', ') }}</td>
                <td>
                    @if ($user->isSuperAdmin())
                        {{ __('users.global_access') }}
                    @endif
                    @foreach ($user->mountainAssignments->where('is_active', true)->whereNull('revoked_at') as $assignment)
                        <p>{{ $assignment->mountain->name }}</p>
                    @endforeach
                    @foreach ($user->basecampAssignments->where('is_active', true)->whereNull('revoked_at') as $assignment)
                        <p>{{ $assignment->basecamp->name }}</p>
                    @endforeach
                </td>
                <td>{{ $user->is_active ? __('common.active') : __('common.inactive') }}</td>
                <td>@include('admin.partials.user-actions')</td>
            </tr>
        @endforeach
        <x-slot:pagination><x-admin.pagination :records="$users" /></x-slot:pagination>
    </x-admin.remote-table>
@endsection
