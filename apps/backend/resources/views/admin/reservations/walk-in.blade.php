@extends('layouts.admin')
@section('title', __('reservations.walk_in'))
@section('content')
<x-admin.page-header :title="__('reservations.walk_in')" :description="__('reservations.walk_in_hint')"><x-slot:actions>@can('viewAny', \App\Models\Reservation::class)<a class="secondary" href="{{ route('admin.reservations.index') }}">{{ __('common.back') }}</a>@endcan</x-slot:actions></x-admin.page-header>
<form method="POST" action="{{ route('admin.check-ins.store') }}" data-admin-form data-refresh="walk-in" x-data="walkInForm" @admin-select-change="if ($event.target.name === 'basecamp_id') changeCamp($event.target.value)" class="space-y-6">
@csrf
<div class="grid items-start gap-6 lg:grid-cols-2">
<section class="panel min-w-0 space-y-5">
<div class="flex items-center gap-3 border-b border-line pb-4"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-forest/10 text-forest"><x-admin.icon name="users" class="size-5" /></span><div><h2 class="text-lg font-semibold">{{ __('reservations.guest_details') }}</h2><p class="mt-1 text-xs text-sage">{{ __('reservations.guest_details_hint') }}</p></div></div>
<x-admin.input name="full_name" :label="__('reservations.full_name')" required maxlength="255" autocomplete="off" />
<div class="grid gap-5 sm:grid-cols-2">
<x-admin.input name="phone" type="tel" :label="__('reservations.phone')" required maxlength="40" autocomplete="off" :hint="__('reservations.phone_checkout_hint')" />
<x-admin.input name="email" type="email" :label="__('reservations.email').' ('.__('reservations.optional').')'" maxlength="255" autocomplete="off" />
</div>
<x-admin.input name="party_size" type="number" :label="__('reservations.party_size')" :value="1" required min="1" max="200" inputmode="numeric" :hint="__('reservations.party_size_hint')" />
<div><label for="member_names" class="text-sm font-medium">{{ __('reservations.member_names') }} <span class="font-normal text-sage">({{ __('reservations.optional') }})</span></label><textarea id="member_names" name="member_names" class="field" rows="4" maxlength="60000" aria-describedby="member_names-help member_names-error">{{ old('member_names') }}</textarea><p id="member_names-help" class="mt-1.5 text-xs text-sage">{{ __('reservations.member_names_hint') }}</p><p id="member_names-error" class="mt-1 text-xs text-danger" role="status">@error('member_names') {{ $message }} @enderror</p></div>
</section>
<div class="min-w-0 space-y-6">
<section class="panel min-w-0 space-y-5">
<div class="flex items-center gap-3 border-b border-line pb-4"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-forest/10 text-forest"><x-admin.icon name="camp" class="size-5" /></span><div><h2 class="text-lg font-semibold">{{ __('reservations.trip_details') }}</h2><p class="mt-1 text-xs text-sage">{{ __('reservations.walk_in_time_hint') }}</p></div></div>
<x-admin.select name="basecamp_id" :label="__('reservations.basecamp_id')" required data-admin-select :data-options-url="route('admin.reservation-options',['resource'=>'basecamps','context'=>'form'])"><option value="">{{ __('reservations.choose') }}</option>@if($camp)<option value="{{ $camp->id }}" selected>{{ $camp->name }}</option>@endif</x-admin.select>
<div x-ref="trailWrap"><x-admin.select name="hiking_trail_id" :label="__('reservations.hiking_trail_id')" required data-admin-select x-ref="trailSelect" :data-options-url="route('admin.reservation-options',['resource'=>'trails','context'=>'form','basecamp_id'=>$camp?->id])"><option value="">{{ __('reservations.choose') }}</option>@if($trail)<option value="{{ $trail->id }}" selected>{{ $trail->name }}</option>@endif</x-admin.select></div>
<x-admin.input name="expected_return_at" type="datetime-local" :label="__('reservations.expected_return_at').' ('.config('trails.timezone').')'" :value="$return" required />
<div><label for="notes">{{ __('reservations.notes') }}</label><textarea id="notes" name="notes" class="field" rows="2" maxlength="16000">{{ old('notes') }}</textarea><x-admin.field-error name="notes" /></div>
</section>
<section class="panel min-w-0 space-y-5">
<div class="flex items-center gap-3 border-b border-line pb-4"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-forest/10 text-forest"><x-admin.icon name="shield" class="size-5" /></span><h2 class="text-lg font-semibold">{{ __('reservations.emergency_contact') }}</h2></div>
<x-admin.input name="emergency_name" :label="__('reservations.emergency_name')" required maxlength="255" autocomplete="off" />
<div class="grid gap-5 sm:grid-cols-2">
<x-admin.input name="emergency_relationship" :label="__('reservations.emergency_relationship')" required maxlength="80" autocomplete="off" />
<x-admin.input name="emergency_phone" type="tel" :label="__('reservations.emergency_phone')" required maxlength="40" autocomplete="off" />
</div>
</section>
</div>
</div>
<div class="sticky bottom-4 flex justify-end gap-3 rounded-xl border border-line bg-surface p-4 shadow-lg"><button class="button" data-submit-button>{{ __('reservations.walk_in_submit') }}</button></div>
</form>
@endsection
