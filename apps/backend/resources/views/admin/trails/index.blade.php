@extends('layouts.admin')
@section('title', __('trails.'.$resource))
@section('content')
<x-admin.page-header :title="__('trails.'.$resource)" :description="__('trails.hint')">
<x-slot:actions>@can('create', $service->model($resource))<a class="button" href="{{ route('admin.'.$resource.'.create') }}" data-modal-url="{{ route('admin.'.$resource.'.create') }}">{{ __('trails.add') }}</a>@endcan</x-slot:actions>
</x-admin.page-header>
<form method="GET" data-table-filters="{{ $resource }}" class="panel mb-6 grid gap-4 sm:grid-cols-3">
<x-admin.input name="search" :label="__('common.search')" :value="request('search')" />
@foreach ($resource === 'trails' ? ['mountain_id'=>'mountains','basecamp_id'=>'basecamps'] : ['basecamp_id'=>'basecamps','hiking_trail_id'=>'trails'] as $field=>$optionResource)
<x-admin.select :name="$field" :label="__('trails.'.$field)" data-admin-select :data-options-url="route('admin.options', ['resource'=>$optionResource,'context'=>'trail-filter:'.$resource])">
<option value="">{{ __('trails.all') }}</option>
@php
$optionQuery = match($optionResource) { 'mountains' => app(\App\Services\Authorization\AccessScopeService::class)->mountains(auth()->user()), 'basecamps' => app(\App\Services\Authorization\AccessScopeService::class)->basecamps(auth()->user()), default => $service->query(auth()->user(),'trails') };
$selected = request($field) ? (clone $optionQuery)->find(request($field)) : null;
@endphp
@if ($selected)<option value="{{ $selected->id }}" selected>{{ $selected->name }}</option>@endif
</x-admin.select>
@endforeach
@if ($resource === 'trails')
<x-admin.select name="status" :label="__('common.status')"><option value="">{{ __('trails.all') }}</option>@foreach(['active','inactive'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ __('common.'.$status) }}</option>@endforeach</x-admin.select>
@endif
@if ($resource === 'trail_quotas')
@foreach (['date_from','date_to'] as $field)<x-admin.input :name="$field" type="date" :label="__('trails.'.$field)" :value="request($field)" />@endforeach
@endif
<button class="button self-end">{{ __('common.apply') }}</button>
</form>
<x-admin.remote-table :resource="$resource" :label="__('trails.'.$resource)">
<x-slot:head><tr>@foreach ($service->columns($resource) as $field)<th>{{ __('trails.'.$field) }}</th>@endforeach<th>{{ __('common.actions') }}</th></tr></x-slot:head>
@foreach ($records as $record)<tr>@foreach ($service->columns($resource) as $field)<td>{{ $service->value($record,$field) }}</td>@endforeach<td>@include('admin.trails.actions')</td></tr>@endforeach
<x-slot:pagination><x-admin.pagination :records="$records" /></x-slot:pagination>
</x-admin.remote-table>
<p class="mt-4 text-sm text-sage">{{ __('trails.semantics') }}</p>
@endsection
