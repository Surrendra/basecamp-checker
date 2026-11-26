@extends($fragment ?? false ? 'layouts.fragment' : 'layouts.admin')
@section('title', $record ? __('users.edit_user') : __('users.create_user'))
@section('content')
    @php
        $selectedRoles = old('roles', $record?->roles()->pluck('roles.id')->all() ?? []);
        $selectedMountains = old(
            'mountains',
            $record
                ?->mountainAssignments()
                ->where('is_active', true)
                ->whereNull('revoked_at')
                ->pluck('mountain_id')
                ->all() ?? [],
        );
        $selectedBasecamps = old(
            'basecamps',
            $record
                ?->basecampAssignments()
                ->where('is_active', true)
                ->whereNull('revoked_at')
                ->pluck('basecamp_id')
                ->all() ?? [],
        );
    @endphp
    <x-admin.page-header :title="$record ? __('users.edit_user') : __('users.add_new')" :description="__('users.form_description')" />
    <form method="POST" action="{{ $record ? route('admin.users.update', $record) : route('admin.users.store') }}"
        class="panel space-y-7" data-admin-form @if (!$record) data-reset-on-success @endif
        data-refresh="users" x-data="{ busy: false }">
        @csrf
        @if ($record)
            @method('PUT')
        @endif
        <section class="form-section">
            <div>
                <h2>{{ __('users.basic_information') }}</h2>
                <p>{{ __('users.basic_description') }}</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="name" :label="__('users.full_name')" :value="$record?->name" required autocomplete="name" />
                <x-admin.input name="email" :label="__('auth.email')" type="email" :value="$record?->email" required
                    autocomplete="email" />
            </div>
        </section>
        <section class="form-section">
            <div>
                <h2>{{ __('users.authentication') }}</h2>
                <p>{{ $record ? __('users.keep_password') : __('users.choose_password') }}</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="password" :label="$record ? __('users.optional_password') : __('auth.password')" type="password" autocomplete="new-password"
                    :required="!$record" :hint="__('auth.password_hint')" />
                <x-admin.input name="password_confirmation" :label="__('auth.confirm_password')" type="password" autocomplete="new-password"
                    :required="!$record" />
            </div>
        </section>
        <section class="form-section">
            <div>
                <h2>{{ __('navigation.roles') }}</h2>
                <p>{{ __('users.roles_hint') }}</p>
            </div>
            <div>
                <label class="sr-only" for="roles-select">{{ __('users.assigned_roles') }}</label>
                <select id="roles-select" name="roles[]" class="field" multiple data-admin-select
                    data-options-url="{{ route('admin.options', ['resource' => 'roles']) }}" aria-describedby="roles-error">
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected(in_array($role->id, $selectedRoles))>
                            {{ \App\Support\UiLabels::role($role) }}</option>
                    @endforeach
                </select>
                <x-admin.field-error name="roles" />
            </div>
        </section>
        <section class="form-section">
            <div>
                <h2>{{ __('users.mountain_scope') }}</h2>
                <p>{{ __('users.mountain_form_hint') }}</p>
            </div>
            <div>
                <label class="sr-only" for="mountains-select">{{ __('users.assigned_mountains') }}</label>
                <select id="mountains-select" name="mountains[]" class="field" multiple data-admin-select
                    data-options-url="{{ route('admin.options', ['resource' => 'mountains']) }}"
                    aria-describedby="mountains-error">
                    @foreach ($mountains as $mountain)
                        <option value="{{ $mountain->id }}" @selected(in_array($mountain->id, $selectedMountains))>{{ $mountain->name }}</option>
                    @endforeach
                </select>
                <x-admin.field-error name="mountains" />
            </div>
        </section>
        <section class="form-section">
            <div>
                <h2>{{ __('users.basecamp_scope') }}</h2>
                <p>{{ __('users.basecamp_form_hint') }}</p>
            </div>
            <div>
                <label class="sr-only" for="basecamps-select">{{ __('users.assigned_basecamps') }}</label>
                <select id="basecamps-select" name="basecamps[]" class="field" multiple data-admin-select
                    data-options-url="{{ route('admin.options', ['resource' => 'basecamps']) }}"
                    aria-describedby="basecamps-error">
                    @foreach ($basecamps as $basecamp)
                        <option value="{{ $basecamp->id }}" @selected(in_array($basecamp->id, $selectedBasecamps))>{{ $basecamp->name }}</option>
                    @endforeach
                </select>
                <x-admin.field-error name="basecamps" />
            </div>
        </section>
        <section class="form-section">
            <div>
                <h2>{{ __('users.account_status') }}</h2>
                <p>{{ __('users.status_hint') }}</p>
            </div>
            <x-admin.select name="is_active" :label="__('common.status')" required>
                <option value="1" @selected(old('is_active', $record?->is_active ?? true))>{{ __('common.active') }}</option>
                <option value="0" @selected(!old('is_active', $record?->is_active ?? true))>{{ __('common.inactive') }}</option>
            </x-admin.select>
        </section>
        <div class="flex flex-wrap justify-end gap-3 border-t border-line pt-6">
            <a data-modal-cancel class="secondary" href="{{ route('admin.users.index') }}">{{ __('common.cancel') }}</a>
            <button class="button" data-submit-button>{{ __('users.save_user') }}</button>
        </div>
    </form>
@endsection
