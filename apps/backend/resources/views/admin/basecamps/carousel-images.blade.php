    <section data-gallery-count="{{ $photos->count() }}" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3" aria-label="{{ __('carousel.title') }}">
        @forelse ($photos as $photo)
            <article class="panel min-w-0 space-y-4">
                <a href="{{ route('admin.basecamps.carousel-images.image', [$camp->id, $photo->id]) }}" target="_blank" rel="noopener"><img src="{{ route('admin.basecamps.carousel-images.image', [$camp->id, $photo->id]) }}" alt="{{ $photo->caption ?: $camp->name }}" width="{{ $photo->width }}" height="{{ $photo->height }}" class="aspect-[4/3] w-full rounded-lg object-cover" loading="lazy"></a>
                @can('update', $camp)
                    <form method="POST" action="{{ route('admin.basecamps.carousel-images.update', [$camp->id, $photo->id]) }}" class="space-y-3">
                        @csrf @method('PUT')
                        <label for="caption-{{ $photo->id }}" class="block text-sm font-medium">{{ __('carousel.caption') }}</label>
                        <input id="caption-{{ $photo->id }}" name="caption" value="{{ $photo->caption }}" maxlength="255" class="field">
                        <label for="order-{{ $photo->id }}" class="block text-sm font-medium">{{ __('carousel.order') }}</label>
                        <input id="order-{{ $photo->id }}" name="sort_order" type="number" value="{{ $photo->sort_order }}" min="0" max="65535" required class="field">
                        <input type="hidden" name="is_active" value="0">
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($photo->is_active)> {{ __('carousel.active') }}</label>
                        <button class="secondary">{{ __('common.save') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.basecamps.carousel-images.destroy', [$camp->id, $photo->id]) }}" x-data="{ confirming: false }" class="border-t border-line pt-3">
                        @csrf @method('DELETE')
                        <button type="button" class="text-sm text-danger underline" @click="confirming = true" x-show="!confirming">{{ __('carousel.delete') }}</button>
                        <div x-cloak x-show="confirming" class="space-y-3"><p class="text-sm">{{ __('carousel.delete_hint') }}</p><div class="flex gap-3"><button class="secondary text-danger">{{ __('carousel.delete') }}</button><button type="button" class="secondary" @click="confirming = false">{{ __('common.cancel') }}</button></div></div>
                    </form>
                @else
                    <p class="text-sm">{{ $photo->caption }}</p>
                @endcan
            </article>
        @empty
            <p class="panel text-sage sm:col-span-2 xl:col-span-3">{{ __('carousel.empty') }}</p>
        @endforelse
    </section>
