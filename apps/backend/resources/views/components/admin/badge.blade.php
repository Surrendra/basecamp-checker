@props(['active' => null])
<span {{ $attributes->class(['badge', 'status-active' => $active === true, 'status-inactive' => $active === false]) }}>
    @if($active !== null)
        <span aria-hidden="true" class="size-1.5 rounded-full bg-current"></span>
    @endif
    {{ $slot }}
</span>
