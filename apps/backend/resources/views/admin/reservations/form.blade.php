@extends('layouts.admin')
@section('title', $record ? $record->code : __('reservations.add'))
@section('content')
<x-admin.page-header :title="$record ? $record->code : __('reservations.add')" :description="__('reservations.draft_hint')"><x-slot:actions><a class="secondary" href="{{ route('admin.reservations.index') }}">{{ __('common.back') }}</a></x-slot:actions></x-admin.page-header>
<form method="POST" action="{{ $record ? route('admin.reservations.update',$record->id) : route('admin.reservations.store') }}" data-admin-form data-refresh="reservations" data-success-url="{{ route('admin.reservations.index') }}" x-data="reservationForm" @submit.capture="guardParticipants($event)" @admin-form-reset="resetRows()" @admin-select-change="if ($event.target.name === 'basecamp_id') changeCamp($event.target.value)" class="space-y-6">
@csrf @if($record) @method('PUT') @endif
<script type="application/json" x-ref="seed">{!! json_encode(['rows'=>$rows,'leader'=>old('leader_index',$leader === false ? 0 : $leader)], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
<div class="grid items-start gap-6 lg:grid-cols-2">
<section class="panel min-w-0 space-y-5">
<div class="flex items-center gap-3 border-b border-line pb-4"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-forest/10 text-forest"><x-admin.icon name="camp" class="size-5" /></span><div><h2 class="text-lg font-semibold">{{ __('reservations.trip_details') }}</h2><p class="mt-1 text-xs text-sage">{{ __('reservations.timezone_hint') }}</p></div></div>
<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
@if($record)
<div><x-admin.input name="basecamp_name" :label="__('reservations.basecamp_id')" :value="$camp->name" readonly /><input type="hidden" name="basecamp_id" value="{{ $camp->id }}"><x-admin.field-error name="basecamp_id" /></div>
@else
<x-admin.select name="basecamp_id" :label="__('reservations.basecamp_id')" required data-admin-select :data-options-url="route('admin.reservation-options',['resource'=>'basecamps','context'=>'form'])"><option value="">{{ __('reservations.choose') }}</option>@if($camp)<option value="{{ $camp->id }}" selected>{{ $camp->name }}</option>@endif</x-admin.select>
@endif
<div x-ref="trailWrap"><x-admin.select name="hiking_trail_id" :label="__('reservations.hiking_trail_id')" required data-admin-select x-ref="trailSelect" :data-options-url="route('admin.reservation-options',['resource'=>'trails','context'=>'form','basecamp_id'=>$camp?->id])"><option value="">{{ __('reservations.choose') }}</option>@if($trail)<option value="{{ $trail->id }}" selected>{{ $trail->name }}</option>@endif</x-admin.select></div>
<div class="sm:col-span-2 lg:col-span-1 xl:col-span-2"><x-admin.select name="type" :label="__('reservations.type')">@foreach(['individual','group'] as $type)<option value="{{ $type }}" @selected(old('type',$record?->type ?? 'individual') === $type)>{{ __('reservations.'.$type) }}</option>@endforeach</x-admin.select></div>
@foreach(['starts_at','expected_return_at'] as $field)<x-admin.input :name="$field" type="datetime-local" :label="__('reservations.'.$field).' ('.config('trails.timezone').')'" :value="$record ? \App\Services\Administration\TrailAdministration::local($record->$field) : null" required />@endforeach
</div>
<div><label for="notes">{{ __('reservations.notes') }}</label><textarea id="notes" name="notes" class="field" rows="3" maxlength="16000">{{ old('notes',$record?->notes) }}</textarea><x-admin.field-error name="notes" /></div>
</section>
<section class="panel min-w-0 space-y-5" x-ref="participantEditor">
<div class="flex items-center gap-3 border-b border-line pb-4"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-forest/10 text-forest"><x-admin.icon name="users" class="size-5" /></span><div><h2 class="text-lg font-semibold">{{ __('reservations.participant_input') }}</h2><p class="mt-1 text-xs text-sage">{{ __('reservations.participant_input_hint') }}</p></div></div>
<p class="rounded-lg bg-forest/5 px-3 py-2 text-sm text-forest" x-show="editingId !== null" x-cloak>{{ __('reservations.editing_participant') }}</p>
<div><label for="participant-source" class="text-sm font-medium">{{ __('reservations.profile_source') }}</label><select id="participant-source" class="field" x-model="draft.source" @change="switchParticipantSource()"><option value="new">{{ __('reservations.new_hiker') }}</option><option value="existing">{{ __('reservations.existing_hiker') }}</option></select></div>
<div x-show="draft.source === 'existing'">
<label for="participant-picker" class="text-sm font-medium">{{ __('reservations.hiker') }}</label>
<select id="participant-picker" x-ref="participantPicker" data-admin-select :disabled="draft.source !== 'existing'" @input="selectParticipant($event)" class="field" data-options-url="{{ route('admin.reservation-options',['resource'=>'hikers','context'=>'form']) }}" aria-describedby="participant-editor-error"><option value=""></option></select>
</div>
<div x-show="draft.source === 'new'"><label for="participant-name" class="text-sm font-medium">{{ __('reservations.full_name') }}</label><input id="participant-name" x-ref="participantName" class="field" x-model="draft.full_name" :disabled="draft.source !== 'new'" maxlength="255" autocomplete="off" @keydown.enter.prevent="saveParticipant()" aria-describedby="participant-editor-error"></div>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
<div><label for="participant-phone" class="text-sm font-medium">{{ __('reservations.phone') }} <span class="font-normal text-sage">({{ __('reservations.optional') }})</span></label><input id="participant-phone" x-ref="participantPhone" type="tel" @keydown.enter.prevent="saveParticipant()" class="field" x-model="draft.phone" :readonly="draft.source === 'existing'" maxlength="40" autocomplete="tel" aria-describedby="participant-editor-error"></div>
<div><label for="participant-email" class="text-sm font-medium">{{ __('reservations.email') }} <span class="font-normal text-sage">({{ __('reservations.optional') }})</span></label><input id="participant-email" x-ref="participantEmail" type="email" @keydown.enter.prevent="saveParticipant()" class="field" x-model="draft.email" :readonly="draft.source === 'existing'" maxlength="255" autocomplete="email" aria-describedby="participant-editor-error"></div>
</div>
<p class="text-xs text-sage" x-show="draft.source === 'existing'">{{ __('reservations.existing_contact_hint') }}</p>
<div id="participant-editor-error" class="text-sm text-danger" role="alert" x-show="participantError" x-cloak>
@foreach(['name_required','pick_hiker','duplicate_participant','participant_limit','participant_name_long','participant_pending','participants_required','participant_phone_long','participant_email_invalid'] as $errorKey)<p x-show="participantError === '{{ $errorKey }}'">{{ __('reservations.'.$errorKey) }}</p>@endforeach
</div>
<div class="flex flex-wrap items-center justify-end gap-3 border-t border-line pt-4"><button type="button" class="secondary" @click="cancelParticipantEdit()"><span x-show="editingId !== null" x-cloak>{{ __('common.cancel') }}</span><span x-show="editingId === null">{{ __('reservations.clear_participant') }}</span></button><button type="button" class="button" @click="saveParticipant()" :disabled="rows.length >= 200 && editingId === null"><span x-show="editingId === null">{{ __('reservations.add_to_list') }}</span><span x-show="editingId !== null" x-cloak>{{ __('reservations.update_participant') }}</span></button></div>
</section>
</div>
<section class="panel min-w-0 space-y-4" x-ref="participants">
<div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4"><div class="flex items-center gap-3"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-forest/10 text-forest"><x-admin.icon name="assignment" class="size-5" /></span><h2 class="text-lg font-semibold">{{ __('reservations.participants_list') }}</h2></div><span class="rounded-full bg-forest/10 px-3 py-1 text-sm font-semibold text-forest"><span x-text="rows.length">0</span> / 200</span></div>
<p class="text-sm text-sage">{{ __('reservations.participant_hint') }}</p><p class="text-xs text-sage">{{ __('reservations.participant_staged_hint') }}</p><x-admin.field-error name="participants" /><x-admin.field-error name="leader_index" />
<div class="overflow-x-auto"><table class="table"><caption class="sr-only">{{ __('reservations.participants_list') }}</caption><thead><tr><th scope="col">#</th><th scope="col">{{ __('reservations.full_name') }}</th><th scope="col">{{ __('reservations.phone') }}</th><th scope="col">{{ __('reservations.email') }}</th><th scope="col">{{ __('reservations.profile_source') }}</th><th scope="col">{{ __('reservations.leader_index') }}</th><th scope="col">{{ __('common.actions') }}</th></tr></thead><tbody>
<template x-for="(row, index) in rows" :key="row.uid"><tr :class="editingId === row.uid ? 'bg-forest/5' : ''">
<td x-text="index + 1"></td><td><span class="font-medium" x-text="row.source === 'existing' ? row.label : row.full_name"></span>
<input type="hidden" :name="'participants['+index+'][hiker_id]'" :value="row.hiker_id" :disabled="row.source !== 'existing'">
<input type="hidden" :name="'participants['+index+'][full_name]'" :value="row.full_name" :disabled="row.source !== 'new'">
<input type="hidden" :name="'participants['+index+'][phone]'" :value="row.phone" :disabled="row.source !== 'new'"><input type="hidden" :name="'participants['+index+'][email]'" :value="row.email" :disabled="row.source !== 'new'">
</td><td x-text="row.phone || '—'"></td><td x-text="row.email || '—'" class="break-all"></td><td><span x-show="row.source === 'new'">{{ __('reservations.profile_new_label') }}</span><span x-show="row.source === 'existing'">{{ __('reservations.profile_existing_label') }}</span></td>
<td><input type="radio" name="leader_index" :value="index" x-model="leader" :aria-label="@js(__('reservations.leader_index')) + ' ' + (index + 1)"></td>
<td><div class="flex gap-1"><button type="button" class="icon-button" @click="openParticipant(row.uid)" aria-label="{{ __('common.edit') }}"><x-admin.icon name="edit" class="size-4" /></button><button type="button" class="icon-button text-danger" @click="deleteParticipant(row.uid)" aria-label="{{ __('reservations.remove_participant') }}"><x-admin.icon name="close" class="size-4" /></button></div></td>
</tr></template>
<tr x-show="rows.length === 0"><td colspan="7" class="py-10 text-center text-sage">{{ __('reservations.participant_list_empty') }}</td></tr>
</tbody></table></div>
</section>
<div class="sticky bottom-4 flex justify-end gap-3 rounded-xl border border-line bg-surface p-4 shadow-lg"><a class="secondary" href="{{ route('admin.reservations.index') }}">{{ __('common.cancel') }}</a><button class="button" data-submit-button>{{ __('common.save') }}</button></div>
</form>
@endsection
