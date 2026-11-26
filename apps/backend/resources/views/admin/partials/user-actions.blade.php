@if (auth()->user()->can('update', $user) || ($user->is_active && auth()->user()->can('delete', $user)))
    <x-admin.actions-dropdown>
        @can('update', $user)
            <a class="action-item" data-modal-url="{{ route('admin.users.edit', $user) }}"
                href="{{ route('admin.users.edit', $user) }}">
                <x-admin.icon name="edit" class="size-4" />{{ __('users.edit_user') }}
            </a>
        @endcan
        @if ($user->is_active)
            @can('delete', $user)
                <button type="button" class="action-item text-danger"
                    data-confirm-url="{{ route('admin.users.destroy', $user) }}"
                    data-confirm-label="{{ __('common.deactivate') }}">
                    <x-admin.icon name="close" class="size-4" />{{ __('common.deactivate') }}
                </button>
            @endcan
        @endif
    </x-admin.actions-dropdown>
@endif
