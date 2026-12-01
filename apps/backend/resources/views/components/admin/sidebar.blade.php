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
        @foreach (config('admin-navigation') as $group)
            @canany(array_column($group['items'], 'permission'))
                <div>
                    <p class="sidebar-group-title mb-3 px-3 text-[11px] font-semibold uppercase tracking-widest text-sage">
                        {{ __($group['label']) }}
                    </p>
                    <div class="space-y-1">
                        @foreach ($group['items'] as $item)
                            @can($item['permission'])
                                <x-admin.nav-item :href="route($item['route'])" :label="__($item['label'])"
                                    :icon="$item['icon']" :active="request()->routeIs(...(array) $item['active'])" />
                            @endcan
                        @endforeach
                    </div>
                </div>
            @endcanany
        @endforeach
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
