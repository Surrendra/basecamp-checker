<x-admin.actions-dropdown>
@can('view', $record)<a class="action-item" href="{{ route('admin.'.$resource.'.show', $record->id) }}">{{ __('master.detail') }}</a>@endcan
@if ($resource === 'trails' && $record->gpx_path)
@can('view', $record)<a class="action-item" href="{{ route('admin.trails.show', $record->id) }}#gpx">{{ __('trails.gpx_view') }}</a>@endcan
@endif
@can('update', $record)
@if (!($record instanceof \App\Models\TrailClosure) || $record->starts_at->isFuture())
<a class="action-item" href="{{ route('admin.'.$resource.'.edit', $record->id) }}" data-modal-url="{{ route('admin.'.$resource.'.edit', $record->id) }}">{{ __('common.edit') }}</a>
@endif
@endcan
@if ($resource === 'trails')
@php($next = $record->status === 'active' ? 'inactive' : 'active')
@can($next === 'inactive' ? 'deactivate' : 'update', $record)
<button class="action-item" type="button" data-confirm-url="{{ route('admin.trails.status', $record->id) }}" data-confirm-method="PATCH" data-confirm-status="{{ $next }}" data-confirm-refresh="trails" data-confirm-label="{{ $next === 'inactive' ? __('common.deactivate') : __('master.activate') }}" data-confirm-description="{{ __('trails.hint') }}">{{ $next === 'inactive' ? __('common.deactivate') : __('master.activate') }}</button>
@endcan
@endif
</x-admin.actions-dropdown>
