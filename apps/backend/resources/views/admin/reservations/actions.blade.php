<x-admin.actions-dropdown>
@can('view', $record)<a class="action-item" href="{{ route('admin.reservations.show',$record->id) }}">{{ __('master.detail') }}</a>@endcan
@can('update', $record)<a class="action-item" href="{{ route('admin.reservations.edit',$record->id) }}">{{ __('common.edit') }}</a>@endcan
@if ($record->status === 'draft')
@can('confirm', $record)<a class="action-item" href="{{ route('admin.reservations.transition-form',[$record->id,'confirm']) }}" data-modal-url="{{ route('admin.reservations.transition-form',[$record->id,'confirm']) }}">{{ __('reservations.confirm') }}</a>@endcan
@endif
@if (in_array($record->status,['draft','confirmed'],true) && $record->starts_at->isFuture())
@can('cancel', $record)<a class="action-item text-danger" href="{{ route('admin.reservations.transition-form',[$record->id,'cancel']) }}" data-modal-url="{{ route('admin.reservations.transition-form',[$record->id,'cancel']) }}">{{ __('reservations.cancel') }}</a>@endcan
@endif
@can('checkout', $record)<a class="action-item" href="{{ route('admin.reservations.checkout-form',$record->id) }}" data-modal-url="{{ route('admin.reservations.checkout-form',$record->id) }}">{{ __('reservations.checkout') }}</a>@endcan
</x-admin.actions-dropdown>
