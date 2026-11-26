<x-admin.actions-dropdown>
    @can('view', $record)
        <a class="action-item" href="{{ route('admin.'.$resource.'.show', $record->id) }}"><x-admin.icon name="eye" class="size-4" />{{ __('master.detail') }}</a>
    @endcan
    @can('update', $record)
        <a class="action-item" href="{{ route('admin.'.$resource.'.edit', $record->id) }}" data-modal-url="{{ route('admin.'.$resource.'.edit', $record->id) }}"><x-admin.icon name="edit" class="size-4" />{{ __('common.edit') }}</a>
    @endcan
    @php
        $nextStatus = $record->status === 'active' ? 'inactive' : 'active';
        $ability = $nextStatus === 'inactive' ? 'deactivate' : 'update';
        $label = $nextStatus === 'inactive' ? __('common.deactivate') : __('master.activate');
    @endphp
    @can($ability, $record)
        <button type="button" class="action-item {{ $nextStatus === 'inactive' ? 'text-danger' : 'text-forest' }}"
            data-confirm-url="{{ route('admin.'.$resource.'.status', $record->id) }}" data-confirm-label="{{ $label }}"
            data-confirm-method="PATCH" data-confirm-status="{{ $nextStatus }}" data-confirm-refresh="{{ $resource }}"
            data-confirm-description="{{ __('master.confirm_status') }}">
            <x-admin.icon :name="$nextStatus === 'inactive' ? 'close' : 'check'" class="size-4" />{{ $label }}
        </button>
    @endcan
</x-admin.actions-dropdown>
