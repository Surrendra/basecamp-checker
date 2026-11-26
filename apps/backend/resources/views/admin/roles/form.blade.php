@extends($fragment ?? false ? 'layouts.fragment' : 'layouts.admin')
@section('title', $record ? __('roles.edit_role') : __('roles.create_role'))
@section('content')
    @php
        $selectedPermissions = old('permissions', $record?->permissions()->pluck('permissions.id')->all() ?? []);
        $systemRole =
            $record &&
            in_array($record->name, ['super_admin', 'mountain_admin', 'basecamp_admin', 'basecamp_staff', 'hiker']);
    @endphp
    <x-admin.page-header :title="$record ? __('roles.edit_role') : __('roles.add_role')" :description="__('roles.form_description')" />
    <form method="POST" action="{{ $record ? route('admin.roles.update', $record) : route('admin.roles.store') }}"
        x-data="permissionPicker(@js($selectedPermissions))" data-admin-form @if (!$record) data-reset-on-success @endif
        data-refresh="roles,role-matrix" @reset="selected = []" class="space-y-6">
        @csrf
        @if ($record)
            @method('PUT')
        @endif
        <section class="panel">
            <div class="form-section border-0 pb-0">
                <div>
                    <h2>{{ __('roles.information') }}</h2>
                    <p>{{ __('roles.information_hint') }}</p>
                </div>
                <div class="space-y-5">
                    @if ($systemRole)
                        <div class="flex items-start gap-3 rounded-lg border border-gold/40 bg-gold/8 p-4 text-sm">
                            <x-admin.icon name="shield" class="text-forest" />
                            <p class="!mt-0 !text-sm">{{ __('roles.protected_notice') }}</p>
                        </div>
                    @endif
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-admin.input name="name" :label="__('roles.name')" :value="$record?->name" required :readonly="$systemRole"
                            :hint="__('roles.name_hint')" />
                        <x-admin.input name="label" :label="__('roles.display_name')" :value="$record?->label" required />
                    </div>
                    <x-admin.select name="is_active" :label="__('common.status')" required>
                        <option value="1" @selected(old('is_active', $record?->is_active ?? true))>{{ __('common.active') }}</option>
                        <option value="0" @disabled($systemRole) @selected(!old('is_active', $record?->is_active ?? true))>
                            {{ __('roles.disabled_option') }}</option>
                    </x-admin.select>
                </div>
            </div>
        </section>
        <section class="panel">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold">{{ __('roles.permission_assignment') }}</h2>
                    <p class="mt-1 text-xs text-sage"><span
                            x-text="selected.length">{{ count($selectedPermissions) }}</span>
                        {{ __('roles.selected_count') }}</p>
                </div>
                <button type="button" class="secondary" @click="selected = []">{{ __('roles.clear_all') }}</button>
            </div>
            <div class="my-6 max-w-md">
                <label for="permission-search" class="text-sm font-medium">{{ __('permissions.search') }}</label>
                <input id="permission-search" type="search" class="field" x-model="search"
                    placeholder="{{ __('roles.search_placeholder') }}">
            </div>
            <x-admin.field-error name="permissions" />
            <div class="space-y-4">
                @foreach ($permissions->groupBy(fn($permission) => explode('.', $permission->name)[0]) as $module => $group)
                    <fieldset class="rounded-xl border border-line p-4" x-show="matches(@js($group->pluck('name')->implode(' ')))">
                        <legend class="px-2 text-sm font-semibold capitalize">{{ \App\Support\UiLabels::module($module) }}
                        </legend>
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                            <span
                                class="text-xs text-sage">{{ __('roles.available_count', ['count' => $group->count()]) }}</span>
                            <div class="flex gap-3 text-xs font-medium text-forest">
                                <button type="button"
                                    @click="selectGroup(@js($group->pluck('id')))">{{ __('roles.select_module') }}</button>
                                <button type="button" class="text-sage"
                                    @click="clearGroup(@js($group->pluck('id')))">{{ __('roles.clear_module') }}</button>
                            </div>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($group as $permission)
                                <label class="choice items-center break-all" x-show="matches(@js($permission->name))">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                        x-model="selected" @checked(in_array($permission->id, $selectedPermissions))>
                                    <span>{{ $permission->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <p x-cloak x-show="!matches(@js($permissions->pluck('name')->implode(' ')))" class="py-8 text-center text-sage">
                    {{ __('roles.no_matches') }}
                </p>
            </div>
        </section>
        <div class="flex flex-wrap justify-end gap-3">
            <a data-modal-cancel class="secondary" href="{{ route('admin.roles.index') }}">{{ __('common.cancel') }}</a>
            <button class="button" data-submit-button>{{ __('roles.save_role') }}</button>
        </div>
    </form>
@endsection
