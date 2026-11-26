@props(['title', 'description' => null])
<div class="mb-7 flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
        <h1 class="break-words text-2xl font-semibold tracking-tight sm:text-[28px]">{{ $title }}</h1>
        @if($description)
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-sage">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
