@extends($fragment ?? false ? 'layouts.fragment' : 'layouts.admin')
@section('title', __('master.'.($record ? 'edit_' : 'add_').$resource))
@section('content')
    <x-admin.page-header :title="__('master.'.($record ? 'edit_' : 'add_').$resource)" :description="__('master.'.$resource.'_description')">
        <x-slot:actions>
            @if ($record && $resource === 'basecamps')
                <a class="secondary" href="{{ route('admin.basecamps.gallery', $record->id) }}">{{ __('gallery.title') }}</a><a class="secondary" href="{{ route('admin.basecamps.carousel', $record->id) }}">{{ __('carousel.title') }}</a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>
    <form method="POST" action="{{ $record ? route('admin.'.$resource.'.update', $record->id) : route('admin.'.$resource.'.store') }}" data-admin-form @if (!$record) data-reset-on-success @endif data-refresh="{{ $resource }}" class="space-y-6">
        @csrf
        @if ($record) @method('PUT') @endif
        <section class="panel space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="code" :label="__('master.code')" :value="$record?->code" required maxlength="40" />
                <x-admin.input name="name" :label="__('master.name')" :value="$record?->name" required maxlength="255" />
            </div>
            @if ($resource === 'mountains')
                <x-admin.input name="elevation_meters" type="number" :label="__('master.elevation_meters')" :value="$record?->elevation_meters" min="0" max="999999.99" step="0.01" />
                <div>
                    <label for="description" class="text-sm font-medium">{{ __('master.description') }}</label>
                    <textarea id="description" name="description" class="field" rows="4" maxlength="16000" aria-describedby="description-error" aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}">{{ old('description', $record?->description) }}</textarea>
                    <x-admin.field-error name="description" />
                </div>
            @else
                @if ($record)
                    <x-admin.input name="parent_mountain" :label="__('master.mountain_id')" :value="$record->mountain->name" readonly :hint="__('master.parent_hint')" />
                    <input type="hidden" name="mountain_id" value="{{ $record->mountain_id }}">
                    <x-admin.field-error name="mountain_id" />
                @else
                    <x-admin.select name="mountain_id" :label="__('master.mountain_id')" required data-admin-select :data-options-url="route('admin.options', ['resource' => 'mountains', 'context' => 'master-parent'])" :hint="__('master.parent_hint')">
                        <option value="">{{ __('master.choose_mountain') }}</option>
                        @foreach ($mountains as $mountain)
                            <option value="{{ $mountain->id }}" @selected((string) old('mountain_id') === (string) $mountain->id)>{{ $mountain->name }}</option>
                        @endforeach
                    </x-admin.select>
                @endif
                <x-admin.input name="subdomain" :label="__('master.subdomain')" :value="$record?->subdomain" required maxlength="63" :hint="__('master.subdomain_hint')" />
                <div>
                    <label for="address" class="text-sm font-medium">{{ __('master.address') }}</label>
                    <textarea id="address" name="address" class="field" rows="3" maxlength="16000" aria-describedby="address-error" aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}">{{ old('address', $record?->address) }}</textarea>
                    <x-admin.field-error name="address" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.input name="latitude" type="number" :label="__('master.latitude')" :value="$record?->latitude" min="-90" max="90" step="0.0000001" />
                    <x-admin.input name="longitude" type="number" :label="__('master.longitude')" :value="$record?->longitude" min="-180" max="180" step="0.0000001" />
                    <x-admin.input name="contact_phone" :label="__('master.contact_phone')" :value="$record?->contact_phone" maxlength="40" :hint="__('master.contact_phone_hint')" />
                    <x-admin.input name="daily_capacity" type="number" :label="__('master.daily_capacity')" :value="$record?->daily_capacity ?? 0" required min="0" max="4294967295" step="1" />
                </div>
                @php($reservationsEnabled = (string) (int) old('reservations_enabled', $record?->settings?->reservations_enabled ?? false))
                <x-admin.select name="reservations_enabled" :label="__('master.reservations_enabled')" required :hint="__('master.reservations_enabled_hint')">
                    <option value="0" @selected($reservationsEnabled === '0')>{{ __('master.reservations_off') }}</option>
                    <option value="1" @selected($reservationsEnabled === '1')>{{ __('master.reservations_on') }}</option>
                </x-admin.select>
            @endif
            <p class="text-sm text-sage">{{ __('master.new_status') }}</p>
            @if ($record)<p class="text-sm">{{ __('common.status') }}: {{ __('common.'.$record->status) }}</p>@endif
            <p class="text-xs text-sage">{{ __('master.status_hint') }}</p>
        </section>
        <div class="flex justify-end gap-3">
            <a class="secondary" data-modal-cancel href="{{ route('admin.'.$resource.'.index') }}">{{ __('common.cancel') }}</a>
            <button class="button" data-submit-button>{{ __('common.save') }}</button>
        </div>
    </form>
@endsection
