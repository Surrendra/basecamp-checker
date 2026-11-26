@php
    $menuId = 'actions-' . Str::uuid();
    $triggerId = $menuId . '-trigger';
@endphp
<div class="inline-block text-left">
    <button type="button" id="{{ $triggerId }}" class="secondary" popovertarget="{{ $menuId }}"
        aria-controls="{{ $menuId }}" aria-expanded="false">
        {{ __('common.actions') }}
        <x-admin.icon name="down" class="size-4" />
    </button>
    <div id="{{ $menuId }}" popover="auto" data-action-menu data-trigger-id="{{ $triggerId }}"
        class="action-menu" aria-label="{{ __('common.actions') }}">
        {{ $slot }}
    </div>
</div>
