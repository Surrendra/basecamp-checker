@props(['records'])
@if ($records->hasPages())
    <nav aria-label="{{ __('pagination.label') }}" class="pagination">
        <span>{{ __('pagination.summary', ['first' => $records->firstItem(), 'last' => $records->lastItem(), 'total' => $records->total()]) }}</span>
        <div class="flex items-center gap-2">
            @if ($records->onFirstPage())
                <span class="secondary opacity-50" aria-disabled="true">{{ __('pagination.previous') }}</span>
            @else
                <a class="secondary" href="{{ $records->previousPageUrl() }}"
                    rel="prev">{{ __('pagination.previous') }}</a>
            @endif
            <span class="px-2 tabular-nums">{{ $records->currentPage() }} / {{ $records->lastPage() }}</span>
            @if ($records->hasMorePages())
                <a class="secondary" href="{{ $records->nextPageUrl() }}" rel="next">{{ __('pagination.next') }}</a>
            @else
                <span class="secondary opacity-50" aria-disabled="true">{{ __('pagination.next') }}</span>
            @endif
        </div>
    </nav>
@else
    <div class="pagination">{{ __('pagination.count', ['count' => $records->total()]) }}</div>
@endif
