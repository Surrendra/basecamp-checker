@extends('layouts.admin')
@section('title', __('navigation.dashboard'))
@section('content')
    <div class="mb-7 flex flex-wrap items-center justify-between gap-3">
        <p class="eyebrow">{{ __('dashboard.workspace') }}</p>
        <span class="text-xs text-sage">{{ now()->locale(app()->getLocale())->translatedFormat('l, d F Y') }}</span>
    </div>
    <x-admin.page-header :title="__('dashboard.welcome', ['name' => auth()->user()->name])" :description="__('dashboard.description')">
        <x-slot:actions>
            @foreach (auth()->user()->roles()->where('is_active', true)->get() as $role)
                <x-admin.badge>{{ \App\Support\UiLabels::role($role) }}</x-admin.badge>
            @endforeach
        </x-slot:actions>
    </x-admin.page-header>
    <div class="mb-7 grid gap-5 md:grid-cols-2">
        @foreach ([[__('dashboard.mountains'), $mountainCount, 'mountain', __('dashboard.mountain_scope')], [__('dashboard.basecamps'), $basecampCount, 'camp', __('dashboard.basecamp_scope')]] as [$label, $count, $icon, $description])
            <section class="panel">
                <div class="flex items-center justify-between gap-4">
                    <p class="font-medium text-sage">{{ $label }}</p>
                    <span class="rounded-xl bg-forest/5 p-3 text-forest"><x-admin.icon :name="$icon" /></span>
                </div>
                <p class="mt-2 text-[38px] font-semibold leading-tight tracking-tight tabular-nums">{{ $count }}</p>
                <p class="mt-3 text-xs text-sage">{{ $description }}</p>
            </section>
        @endforeach
    </div>
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
        <section class="panel">
            <h2 class="text-lg font-semibold">{{ __('dashboard.at_a_glance') }}</h2>
            <p class="mt-2 text-sm text-sage">{{ __('dashboard.quick_description') }}</p>
            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                @foreach ([['users', 'users.view', 'users', __('navigation.users'), __('dashboard.users_description')], ['roles', 'roles.view', 'shield', __('navigation.roles'), __('dashboard.roles_description')], ['permissions', 'permissions.view', 'key', __('navigation.permissions'), __('dashboard.permissions_description')], ['staff-assignments', 'basecamp_staff.view', 'assignment', __('navigation.assignments'), __('dashboard.assignments_description')]] as [$module, $permission, $icon, $label, $description])
                    @can($permission)
                        <a href="{{ route('admin.' . $module . '.index') }}" class="quick-link">
                            <span class="rounded-lg bg-sidebar p-2 text-forest"><x-admin.icon :name="$icon" /></span>
                            <span><span class="block font-medium">{{ $label }}</span>
                                <span class="mt-1 block text-xs leading-relaxed text-sage">{{ $description }}</span>
                            </span>
                        </a>
                    @endcan
                @endforeach
            </div>
            @cannot('users.view')
                <div class="mt-5 rounded-xl border border-line bg-sidebar p-5">
                    <x-admin.icon name="leaf" class="mb-3 text-forest" />
                    <p class="font-medium">{{ __('dashboard.field_workspace') }}</p>
                    <p class="mt-2 text-sm leading-relaxed text-sage">
                        {{ __('dashboard.field_description') }}
                    </p>
                </div>
            @endcannot
        </section>
        <section class="panel border-t-2 border-t-gold">
            <div class="flex items-center gap-2"><x-admin.icon name="shield" class="text-forest" />
                <h2 class="text-lg font-semibold">{{ __('dashboard.access_summary') }}</h2>
            </div>
            <dl class="mt-6 space-y-5">
                <div>
                    <dt class="text-xs text-sage">{{ __('dashboard.signed_in_as') }}</dt>
                    <dd class="mt-1 break-words font-medium">{{ auth()->user()->name }}</dd>
                    <dd class="mt-1 break-all text-xs text-sage">{{ auth()->user()->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-sage">{{ __('dashboard.active_roles') }}</dt>
                    <dd class="mt-2 flex flex-wrap gap-2">
                        @foreach (auth()->user()->roles()->where('is_active', true)->get() as $role)
                            <x-admin.badge>{{ \App\Support\UiLabels::role($role) }}</x-admin.badge>
                        @endforeach
                    </dd>
                </div>
            </dl>
            <div class="mt-6 border-t border-line pt-4 text-xs leading-relaxed text-sage">
                {{ __('dashboard.scope_description') }}
            </div>
        </section>
    </div>
@endsection
