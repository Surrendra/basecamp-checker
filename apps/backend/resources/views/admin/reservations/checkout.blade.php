@extends($fragment ? 'layouts.fragment' : 'layouts.admin')
@section('title', __('reservations.checkout'))
@section('content')
<x-admin.page-header :title="__('reservations.checkout')" :description="$record->code" />
<form method="POST" action="{{ route('admin.reservations.checkout',$record->id) }}" data-admin-form data-refresh="reservations" class="space-y-5">@csrf
<section class="panel space-y-4"><p>{{ __('reservations.checkout_hint') }}</p>
@if($record->headcount() > $record->participants_count)<p class="text-sm text-sage">{{ __('reservations.checkout_party_hint', ['count' => $record->headcount()]) }}</p>@endif
<fieldset class="space-y-2"><legend class="text-sm font-medium">{{ __('reservations.checkout_participants') }}</legend>
@foreach($participants as $participant)<label class="flex items-start gap-3 text-sm"><input type="checkbox" name="participant_ids[]" value="{{ $participant->id }}" @checked(! is_array(old('participant_ids')) || in_array((string) $participant->id, array_map('strval', old('participant_ids')), true))><span>{{ $participant->hiker->full_name }}@if($participant->is_leader) · {{ __('reservations.leader_index') }}@endif @if($participant->attendance_status === 'checkout_pending')<span class="text-sage">· {{ __('reservations.checkout_requested_at') }} {{ str_replace('T',' ',\App\Services\Administration\TrailAdministration::local($participant->self_checkout_requested_at)) }}</span>@endif</span></label>@endforeach
<x-admin.field-error name="participant_ids" /></fieldset>
<div><label for="notes">{{ __('reservations.checkout_notes') }}</label><textarea id="notes" name="notes" class="field" rows="2" maxlength="16000">{{ old('notes') }}</textarea><x-admin.field-error name="notes" /></div>
<label class="flex items-start gap-3 text-sm"><input type="checkbox" name="inspection_verified" value="1" @checked(old('inspection_verified'))><span>{{ __('reservations.inspection_verified') }}</span></label><x-admin.field-error name="inspection_verified" />
</section><div class="flex justify-end gap-3"><a class="secondary" data-modal-cancel href="{{ route('admin.reservations.show',$record->id) }}">{{ __('common.back') }}</a><button class="button" data-submit-button>{{ __('reservations.checkout') }}</button></div>
</form>
@endsection
