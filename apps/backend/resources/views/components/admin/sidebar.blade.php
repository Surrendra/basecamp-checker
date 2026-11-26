<aside id="admin-navigation" x-ref="sidebar"
    class="admin-sidebar fixed inset-y-0 left-0 z-40 flex flex-col border-r border-line bg-sidebar
           transition-[width,transform] duration-200"
    :inert="!isDesktop && !mobileOpen" @keydown="trapDrawer($event)" aria-label="{{ __('navigation.admin_navigation') }}">
    <div class="sidebar-brand flex h-20 shrink-0 items-center gap-3 px-5">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3"
            aria-label="{{ __('navigation.basecamp_dashboard') }}">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-forest text-white">
                <x-admin.icon name="mountain" class="size-6" />
            </span>
            <span class="sidebar-copy"><span class="block text-base font-semibold tracking-tight">Basecamp</span>
                <span class="text-[11px] tracking-widest text-sage">{{ __('navigation.management') }}</span>
            </span>
        </a>
        <button type="button" class="icon-button ml-auto lg:hidden" @click="closeDrawer()"
            aria-label="{{ __('navigation.close') }}">
            <x-admin.icon name="close" />
        </button>
    </div>
    <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-6" aria-label="{{ __('navigation.main') }}">
        @can('dashboard.view')
            <div>
                <p class="sidebar-group-title mb-3 px-3 text-[11px] font-semibold uppercase tracking-widest text-sage">
                    {{ __('navigation.workspace') }}</p>
                <x-admin.nav-item :href="route('dashboard')" :label="__('navigation.dashboard')" icon="dashboard" :active="request()->routeIs('dashboard')" />
            </div>
        @endcan
        @canany(['mountains.view', 'basecamps.view'])
            <div>
                <p class="sidebar-group-title mb-3 px-3 text-[11px] font-semibold uppercase tracking-widest text-sage">{{ __('master.master_data') }}</p>
                <div class="space-y-1">
                    @can('mountains.view')
                        <x-admin.nav-item :href="route('admin.mountains.index')" :label="__('master.mountains')" icon="mountain" :active="request()->routeIs('admin.mountains.*')" />
                    @endcan
                    @can('basecamps.view')
                        <x-admin.nav-item :href="route('admin.basecamps.index')" :label="__('master.basecamps')" icon="camp" :active="request()->routeIs('admin.basecamps.*')" />
                    @endcan
                </div>
            </div>
        @endcanany
        @canany(['trails.view', 'trail_quotas.view', 'trail_closures.view'])
        <div><p class="sidebar-group-title mb-3 px-3 text-[11px] font-semibold uppercase tracking-widest text-sage">{{ __('trails.trails') }}</p><div class="space-y-1">
        @foreach (['trails','trail_quotas','trail_closures'] as $module)
        @can($module.'.view')<x-admin.nav-item :href="route('admin.'.$module.'.index')" :label="__('trails.'.$module)" icon="mountain" :active="request()->routeIs('admin.'.$module.'.*')" />@endcan
        @endforeach
        </div></div>
        @endcanany
        @can('reservations.view')
        <div><p class="sidebar-group-title mb-3 px-3 text-[11px] font-semibold uppercase tracking-widest text-sage">{{ __('reservations.operations') }}</p><x-admin.nav-item :href="route('admin.reservations.index')" :label="__('reservations.title')" icon="assignment" :active="request()->routeIs('admin.reservations.*')" /></div>
        @endcan
        @canany(['users.view', 'roles.view', 'permissions.view', 'basecamp_staff.view'])
            <div>
                <p class="sidebar-group-title mb-3 px-3 text-[11px] font-semibold uppercase tracking-widest text-sage">
                    {{ __('navigation.people_access') }}
                </p>
                <div class="space-y-1">
                    @can('users.view')
                        <x-admin.nav-item :href="route('admin.users.index')" :label="__('navigation.users')" icon="users" :active="request()->routeIs('admin.users.*')" />
                    @endcan
                    @can('roles.view')
                        <x-admin.nav-item :href="route('admin.roles.index')" :label="__('navigation.roles')" icon="shield" :active="request()->routeIs('admin.roles.*')" />
                    @endcan
                    @can('permissions.view')
                        <x-admin.nav-item :href="route('admin.permissions.index')" :label="__('navigation.permissions')" icon="key" :active="request()->routeIs('admin.permissions.*')" />
                    @endcan
                    @can('basecamp_staff.view')
                        <x-admin.nav-item :href="route('admin.staff-assignments.index')" :label="__('navigation.assignments')" icon="assignment" :active="request()->routeIs('admin.staff-assignments.*')" />
                    @endcan
                </div>
            </div>
        @endcanany
    </nav>
    <div class="sidebar-footer border-t border-line p-4">
        <div class="sidebar-profile flex items-center gap-3 px-2 py-3">
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full border border-line bg-surface font-semibold text-forest">
                {{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}
            </span>
            <div class="sidebar-copy min-w-0">
                <p class="truncate text-sm font-medium">{{ auth()->user()->name }}</p>
                <p class="mt-0.5 text-xs text-sage">{{ __('navigation.admin_workspace') }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="nav-link w-full" title="{{ __('auth.logout') }}" aria-label="{{ __('auth.logout') }}">
                <x-admin.icon name="logout" /><span class="sidebar-copy">{{ __('auth.logout') }}</span>
            </button>
        </form>
    </div>
</aside>
