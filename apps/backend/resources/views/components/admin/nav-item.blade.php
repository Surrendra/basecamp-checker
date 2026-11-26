@props(['href', 'label', 'icon', 'active' => false])
<a
    href="{{ $href }}" class="nav-link {{ $active ? 'active' : '' }}"
    @if($active) aria-current="page" @endif
    title="{{ $label }}" aria-label="{{ $label }}"
    @click="if (mobileOpen) closeDrawer()"
>
    <x-admin.icon :name="$icon" />
    <span class="sidebar-copy">{{ $label }}</span>
</a>
