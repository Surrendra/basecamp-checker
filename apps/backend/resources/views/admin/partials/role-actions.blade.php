@can('update', $role)
    <x-admin.actions-dropdown>
        <a class="action-item" data-modal-url="{{ route('admin.roles.edit', $role) }}"
            href="{{ route('admin.roles.edit', $role) }}">
            <x-admin.icon name="edit" class="size-4" />{{ __('roles.edit_permissions') }}
        </a>
    </x-admin.actions-dropdown>
@endcan
