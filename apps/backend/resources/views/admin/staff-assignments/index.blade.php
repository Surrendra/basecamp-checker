@extends('layouts.admin')
@section('title', __('navigation.assignments'))
@section('content')
    <x-admin.page-header :title="__('navigation.assignments')" :description="__('assignments.description')" />
    @can('basecamp_staff.assign')
        <section class="panel mb-6">
            <h2 class="mb-2 text-lg font-semibold">{{ __('assignments.assign_access') }}</h2>
            <p class="mb-5 text-xs text-sage">{{ __('assignments.scope_hint') }}</p>
            <form method="POST" action="{{ route('admin.staff-assignments.store') }}" data-admin-form data-reset-on-success
                data-refresh="mountain-assignments,basecamp-assignments" x-data="{ type: @js(old('type', 'basecamp')) }">
                @csrf
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.select name="user_id" :label="__('users.user')" required data-admin-select :data-options-url="route('admin.options', ['resource' => 'users'])">
                        <option value="">{{ __('assignments.choose_user') }}</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }} ·
                                {{ $user->roles->map(fn($role) => \App\Support\UiLabels::role($role))->implode(', ') }}
                            </option>
                        @endforeach
                    </x-admin.select>
                    <x-admin.select name="type" :label="__('assignments.type')" x-model="type" required>
                        <option value="basecamp">{{ __('assignments.basecamp') }}</option>
                        <option value="mountain">{{ __('assignments.mountain') }}</option>
                    </x-admin.select>
                    <div x-show="type === 'basecamp'">
                        <x-admin.select name="resource_id" id="basecamp-resource" :label="__('assignments.basecamp')" data-admin-select
                            :data-options-url="route('admin.options', ['resource' => 'basecamps'])" x-bind:disabled="type !== 'basecamp'" x-bind:required="type === 'basecamp'">
                            <option value="">{{ __('assignments.choose_basecamp') }}</option>
                            @foreach ($basecamps as $basecamp)
                                <option value="{{ $basecamp->id }}">{{ $basecamp->name }} · {{ $basecamp->mountain->name }}
                                </option>
                            @endforeach
                        </x-admin.select>
                    </div>
                    <div x-cloak x-show="type === 'mountain'">
                        <x-admin.select name="resource_id" id="mountain-resource" :label="__('assignments.mountain')" data-admin-select
                            :data-options-url="route('admin.options', ['resource' => 'mountains'])" x-bind:disabled="type !== 'mountain'" x-bind:required="type === 'mountain'">
                            <option value="">{{ __('assignments.choose_mountain') }}</option>
                            @foreach ($mountains as $mountain)
                                <option value="{{ $mountain->id }}">{{ $mountain->name }}</option>
                            @endforeach
                        </x-admin.select>
                    </div>
                </div>
                <p class="my-4 text-xs text-sage">{{ __('assignments.inheritance_hint') }}</p>
                <button class="button" data-submit-button>{{ __('assignments.assign_staff') }}</button>
            </form>
        </section>
    @endcan
    <form class="panel mb-6 grid gap-4 sm:grid-cols-3" data-table-filters="mountain-assignments,basecamp-assignments">
        <x-admin.input name="search" :label="__('common.search')" :placeholder="__('assignments.search_placeholder')" />
        <x-admin.select name="status" :label="__('assignments.status')">
            <option value="">{{ __('assignments.all_statuses') }}</option>
            <option value="active">{{ __('common.active') }}</option>
            <option value="revoked">{{ __('assignments.revoked') }}</option>
        </x-admin.select>
        <button class="button self-end mb-4">{{ __('common.apply') }}</button>
    </form>
    <div class="space-y-6">
        @foreach (['mountain' => $mountainAssignments, 'basecamp' => $basecampAssignments] as $type => $assignments)
            <x-admin.remote-table :resource="$type . '-assignments'" :label="__('assignments.' . $type . '_title')">
                <x-slot:head>
                    <tr>
                        <th scope="col">{{ __('assignments.member') }}</th>
                        <th scope="col">{{ __('navigation.roles') }}</th>
                        <th scope="col">{{ __('assignments.' . $type) }}</th>
                        <th scope="col">{{ __('assignments.assigned_on') }}</th>
                        <th scope="col">{{ __('assignments.status') }}</th>
                        <th scope="col">{{ __('common.actions') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($assignments as $assignment)
                    @php
                        $active = $assignment->is_active && !$assignment->revoked_at;
                    @endphp
                    <tr>
                        <td>{{ $assignment->user->name }}</td>
                        <td>{{ $assignment->user->roles->map(fn($role) => \App\Support\UiLabels::role($role))->implode(', ') }}
                        </td>
                        <td>{{ $assignment->{$type}->name }}</td>
                        <td>{{ $assignment->assigned_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? __('assignments.legacy') }}
                        </td>
                        <td>{{ $active ? __('common.active') : __('assignments.revoked') }}</td>
                        <td>@include('admin.partials.assignment-actions')</td>
                    </tr>
                @endforeach
                <x-slot:pagination><x-admin.pagination :records="$assignments->withQueryString()" /></x-slot:pagination>
            </x-admin.remote-table>
        @endforeach
    </div>
@endsection
