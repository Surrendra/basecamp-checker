@extends('layouts.admin')
@section('title', __('reservations.title'))
@section('content')
<x-admin.page-header :title="__('reservations.title')" :description="__('reservations.description')"><x-slot:actions>@can('walkIn', \App\Models\Reservation::class)<a class="button" href="{{ route('admin.check-ins.create') }}">{{ __('reservations.walk_in') }}</a>@endcan @can('create', \App\Models\Reservation::class)<a class="button" href="{{ route('admin.reservations.create') }}">{{ __('reservations.add') }}</a>@endcan</x-slot:actions></x-admin.page-header>
<form method="GET" data-table-filters="reservations" class="panel mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
<x-admin.input name="search" :label="__('common.search')" :value="request('search')" />
@foreach (['basecamp_id'=>'basecamps','hiking_trail_id'=>'trails'] as $key=>$resource)
<x-admin.select :name="$key" :label="__('reservations.'.$key)" data-admin-select :data-options-url="route('admin.reservation-options',['resource'=>$resource,'context'=>'filter'])"><option value="">{{ __('reservations.all') }}</option>@if($options[$key])<option value="{{ $options[$key]->id }}" selected>{{ $options[$key]->name }}</option>@endif</x-admin.select>
@endforeach
@foreach (['status'=>['draft','confirmed','cancelled','in_progress','completed'],'type'=>['individual','group']] as $field=>$values)
<x-admin.select :name="$field" :label="__('reservations.'.$field)"><option value="">{{ __('reservations.all') }}</option>@foreach($values as $value)<option value="{{ $value }}" @selected(request($field) === $value)>{{ __('reservations.'.$value) }}</option>@endforeach</x-admin.select>
@endforeach
@foreach (['date_from','date_to'] as $field)<x-admin.input :name="$field" type="date" :label="__('trails.'.$field)" :value="request($field)" />@endforeach
<button class="button self-end">{{ __('common.apply') }}</button>
</form>
<x-admin.remote-table resource="reservations" :label="__('reservations.title')"><x-slot:head><tr>@foreach(['code','hiking_trail_id','type','starts_at','participants','status'] as $field)<th>{{ __('reservations.'.$field) }}</th>@endforeach<th>{{ __('common.actions') }}</th></tr></x-slot:head>
@foreach($records as $record)<tr><td>{{ $record->code }}</td><td>{{ $record->hikingTrail->name }} · {{ $record->basecamp->name }}</td><td>{{ __('reservations.'.$record->type) }}</td><td>{{ str_replace('T',' ',\App\Services\Administration\TrailAdministration::local($record->starts_at)) }}</td><td>{{ $record->headcount() }}</td><td>{{ __('reservations.'.($record->checkout_pending_count ? 'checkout_pending' : $record->status)) }}</td><td>@include('admin.reservations.actions')</td></tr>@endforeach
<x-slot:pagination><x-admin.pagination :records="$records" /></x-slot:pagination></x-admin.remote-table>
@endsection
