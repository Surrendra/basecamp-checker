@extends($fragment ? 'layouts.fragment' : 'layouts.admin')
@section('title', __('reservations.'.$action))
@section('content')
<x-admin.page-header :title="__('reservations.'.$action)" :description="$record->code" />
<form method="POST" action="{{ route('admin.reservations.transition',[$record->id,$action]) }}" data-admin-form data-refresh="reservations" class="space-y-5">@csrf
<section class="panel space-y-4"><p>{{ __('reservations.'.$action.'_hint') }}</p>
@if($action === 'cancel')<label for="reason">{{ __('reservations.reason') }}</label><textarea id="reason" name="reason" class="field" maxlength="16000" required>{{ old('reason') }}</textarea><x-admin.field-error name="reason" />@endif
</section><div class="flex justify-end gap-3"><a class="secondary" data-modal-cancel href="{{ route('admin.reservations.show',$record->id) }}">{{ __('common.back') }}</a><button class="{{ $action === 'cancel' ? 'danger' : 'button' }}" data-submit-button>{{ __('reservations.'.$action) }}</button></div>
</form>
@endsection
