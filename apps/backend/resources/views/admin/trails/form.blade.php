@extends($fragment ? 'layouts.fragment' : 'layouts.admin')
@section('title', __('trails.'.$resource))
@section('content')
<x-admin.page-header :title="__('trails.'.$resource)" :description="__('trails.hint')" />
<form method="POST" enctype="multipart/form-data" action="{{ $record ? route('admin.'.$resource.'.update', $record->id) : route('admin.'.$resource.'.store') }}" data-admin-form data-refresh="{{ $resource }}" @if (!$record) data-reset-on-success @endif class="space-y-6">
@csrf @if ($record) @method('PUT') @endif
<section class="panel space-y-5">
@if ($record)
<x-admin.input name="parent_name" :label="__('trails.'.$parent)" :value="$resource === 'trails' ? $record->basecamp->name : $record->hikingTrail->name" readonly :hint="__('trails.immutable')" />
<input type="hidden" name="{{ $parent }}" value="{{ $record->$parent }}"><x-admin.field-error :name="$parent" />
@else
<x-admin.select :name="$parent" :label="__('trails.'.$parent)" required data-admin-select :data-options-url="route('admin.options', ['resource'=>$resource === 'trails' ? 'basecamps' : 'trails','context'=>'trail-parent:'.$resource])">
<option value="">{{ __('trails.choose') }}</option>
@foreach ($options as $option)<option value="{{ $option->id }}" @selected((string) old($parent) === (string) $option->id)>{{ $option->name }}</option>@endforeach
</x-admin.select>
@endif
@if ($resource === 'trails')
<x-admin.input name="code" :label="__('trails.code')" :value="$record?->code" required maxlength="40" />
<x-admin.input name="name" :label="__('trails.name')" :value="$record?->name" required maxlength="255" />
<x-admin.input name="distance_km" type="number" :label="__('trails.distance_km')" :value="$record?->distance_km" min="0" max="99999.999" step="0.001" />
<x-admin.input name="gpx_file" type="file" :label="__('trails.gpx_file')" accept=".gpx" :hint="__('trails.gpx_hint')" />
@if ($record?->gpx_path)
@can('view', $record)<a class="text-forest underline" href="{{ route('admin.trails.show', $record->id) }}#gpx">{{ __('trails.gpx_view') }}</a>@endcan
@endif
@elseif ($resource === 'trail_quotas')
<x-admin.input name="quota_date" type="date" :label="__('trails.quota_date')" :value="$record?->quota_date?->format('Y-m-d')" required :readonly="(bool) $record" />
<x-admin.input name="capacity" type="number" :label="__('trails.capacity')" :value="$record?->capacity" required min="0" max="4294967295" step="1" />
@else
@foreach (['starts_at','ends_at'] as $field)
<x-admin.input :name="$field" type="datetime-local" :label="__('trails.'.$field).' ('.config('trails.timezone').')'" :value="$record ? \App\Services\Administration\TrailAdministration::local($record->$field) : null" required />
@endforeach
@endif
@if ($resource !== 'trail_quotas')
@php($textField = $resource === 'trails' ? 'description' : 'reason')
<div><label for="{{ $textField }}">{{ __('trails.'.$textField) }}</label><textarea class="field" id="{{ $textField }}" name="{{ $textField }}" rows="4" maxlength="16000" @required($textField === 'reason')>{{ old($textField,$record?->$textField) }}</textarea><x-admin.field-error :name="$textField" /></div>
@endif
@if ($resource === 'trail_closures')
<label class="flex items-start gap-3 text-sm"><input type="checkbox" name="acknowledge_reservation_conflicts" value="1" @checked(old('acknowledge_reservation_conflicts'))>{{ __('reservations.closure_ack_label') }}</label><x-admin.field-error name="acknowledge_reservation_conflicts" />
@endif
<p class="text-sm text-sage">{{ __('trails.semantics') }}</p>
</section>
<div class="flex justify-end gap-3"><a class="secondary" data-modal-cancel href="{{ route('admin.'.$resource.'.index') }}">{{ __('common.cancel') }}</a><button class="button" data-submit-button>{{ __('common.save') }}</button></div>
</form>
@endsection
