@extends('layouts.admin')
@section('title', __('master.'.$resource))
@section('content')
    <x-admin.page-header :title="__('master.'.$resource)" :description="__('master.'.$resource.'_description')">
        <x-slot:actions>
            @can('create', app(\App\Services\Administration\MasterData::class)->model($resource))
                <a class="button" href="{{ route('admin.'.$resource.'.create') }}" data-modal-url="{{ route('admin.'.$resource.'.create') }}"><x-admin.icon name="plus" class="size-4" />{{ __('master.add_'.$resource) }}</a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>
    <form method="GET" action="{{ route('admin.'.$resource.'.index') }}" data-table-filters="{{ $resource }}" class="panel mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.input name="search" type="search" :label="__('common.search')" :value="request('search')" />
        <x-admin.select name="status" :label="__('common.status')">
            <option value="">{{ __('master.all_statuses') }}</option>
            @foreach (['active', 'inactive'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('common.'.$status) }}</option>
            @endforeach
        </x-admin.select>
        @if ($resource === 'basecamps')
            <x-admin.select name="mountain_id" :label="__('master.mountain_id')" data-admin-select :data-options-url="route('admin.options', ['resource' => 'mountains', 'context' => 'master-filter'])">
                <option value="">{{ __('master.all_mountains') }}</option>
                @foreach ($mountains as $mountain)
                    <option value="{{ $mountain->id }}" @selected((string) request('mountain_id') === (string) $mountain->id)>{{ $mountain->name }}</option>
                @endforeach
            </x-admin.select>
        @endif
        <button class="button self-end mb-4">{{ __('common.apply') }}</button>
    </form>
    <x-admin.remote-table :resource="$resource" :label="__('master.'.$resource)">
        <x-slot:head><tr>
            <th scope="col">{{ __('master.code') }}</th><th scope="col">{{ __('master.name') }}</th>
            @if ($resource === 'mountains')
                <th scope="col">{{ __('master.elevation_meters') }}</th>
            @else
                <th scope="col">{{ __('master.mountain_id') }}</th><th scope="col">{{ __('master.subdomain') }}</th>
            @endif
            <th scope="col">{{ __('common.status') }}</th><th scope="col">{{ __('common.actions') }}</th>
        </tr></x-slot:head>
        @foreach ($records as $record)
            <tr><td>{{ $record->code }}</td><td>{{ $record->name }}</td>
                @if ($resource === 'mountains')
                    <td>{{ $record->elevation_meters ?? '—' }}</td>
                @else
                    <td>{{ $record->mountain->name }}</td><td>{{ $record->subdomain }}</td>
                @endif
                <td>{{ __('common.'.$record->status) }}</td><td>@include('admin.partials.master-actions')</td>
            </tr>
        @endforeach
        <x-slot:pagination><x-admin.pagination :records="$records" /></x-slot:pagination>
    </x-admin.remote-table>
    <p class="mt-4 text-xs text-sage">{{ __('master.status_hint') }}</p>
@endsection
