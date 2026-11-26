@props(['resource', 'label'])
<section class="admin-datatable overflow-hidden rounded-2xl border border-line bg-surface p-4 sm:p-5">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-base font-semibold">{{ $label }}</h2>
        <button type="button" class="secondary" data-refresh-table="{{ $resource }}">{{ __('ajax.refresh') }}</button>
    </div>
    <div class="overflow-x-auto" role="region" aria-label="{{ $label }}" tabindex="0">
        <table class="table" data-admin-table="{{ $resource }}"
            data-url="{{ route('admin.data', ['resource' => $resource]) }}" style="width: 100%">
            <thead>{{ $head }}</thead>
            <tbody>{{ $slot }}</tbody>
        </table>
    </div>
    @isset($pagination)
        <div data-table-fallback>{{ $pagination }}</div>
    @endisset
</section>
