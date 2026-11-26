@props(['label' => __('common.records')])
<div class="overflow-x-auto rounded-xl focus-visible:outline-2" role="region" aria-label="{{ $label }}"
    tabindex="0">
    <table class="table">
        <thead>{{ $head }}</thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
