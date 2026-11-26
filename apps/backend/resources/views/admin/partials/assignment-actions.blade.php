@if ($active)
    @can('basecamp_staff.revoke')
        <x-admin.actions-dropdown>
            <button type="button" class="action-item text-danger"
                data-confirm-url="{{ route('admin.staff-assignments.destroy', [$type, $assignment->id]) }}"
                data-confirm-label="{{ __('common.revoke') }}">
                <x-admin.icon name="close" class="size-4" />{{ __('common.revoke') }}
            </button>
        </x-admin.actions-dropdown>
    @endcan
@endif
