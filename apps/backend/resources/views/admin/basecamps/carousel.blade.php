@extends('layouts.admin')
@section('title', __('carousel.title').' · '.$camp->name)
@section('content')
    <x-admin.page-header :title="__('carousel.title')" :description="$camp->name">
        <x-slot:actions><a class="secondary" href="{{ route('admin.basecamps.show', $camp->id) }}">{{ __('common.back') }}</a></x-slot:actions>
    </x-admin.page-header>
    <div x-data="galleryUpload(@js(['url' => route('admin.basecamps.carousel-images.store', $camp->id), 'refreshUrl' => route('admin.basecamps.carousel', $camp->id), 'count' => $photos->count(), 'maxFileSizeMb' => 10, 'messages' => __('carousel')]))">
    @can('update', $camp)
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.basecamps.carousel-images.store', $camp->id) }}" class="panel space-y-4" x-ref="form" @submit.prevent="upload()" :aria-busy="busy">
            @csrf
            <div><h2 class="text-lg font-semibold">{{ __('carousel.upload') }}</h2><p class="mt-1 text-sm text-sage">{{ __('carousel.hint') }}</p></div>
            <p class="text-sm" x-text="count + ' / 20'">{{ __('carousel.count', ['count' => $photos->count()]) }}</p>
            <div x-ref="dropzone" class="gallery-dropzone" :class="{ 'is-disabled': busy || count >= 20 }" role="group" aria-labelledby="gallery-drop-title" aria-describedby="photo-hint photo-errors">
                <div class="dz-message">
                    <x-admin.icon name="upload" class="mx-auto mb-3 size-8 text-forest" />
                    <p id="gallery-drop-title" class="font-semibold">{{ __('carousel.drop_here') }}</p>
                    <p class="mt-1 text-sm text-sage">{{ __('carousel.or_choose') }}</p>
                    <button type="button" x-ref="choose" class="secondary mt-4" :disabled="!ready || busy || refreshing || count >= 20">{{ __('carousel.choose') }}</button>
                </div>
            </div>
            <div x-ref="previews" class="gallery-upload-previews"></div>
            <template x-ref="previewTemplate"><article class="dz-preview dz-file-preview gallery-upload-preview">
                <div class="dz-image"><img data-dz-thumbnail alt=""></div>
                <div class="dz-details"><p data-dz-name class="truncate font-medium"></p><p data-dz-size class="text-xs text-sage"></p></div>
                <div class="dz-progress"><span data-dz-uploadprogress class="dz-upload"></span></div>
                <p class="dz-error-message text-xs text-danger" data-dz-errormessage></p>
                <button type="button" data-dz-remove class="dz-remove text-sm text-danger underline">{{ __('carousel.remove_queue') }}</button>
            </article></template>
            <p id="photo-hint" class="text-xs text-sage">{{ __('carousel.public_hint') }}</p>
            <div id="photo-errors" role="alert"><p class="whitespace-pre-line text-sm text-danger" x-text="error"></p><x-admin.field-error name="photos" /></div>
            <div x-cloak x-show="busy" class="space-y-2"><progress class="gallery-upload-progress" max="100" :value="progress" aria-label="{{ __('carousel.progress') }}"></progress><p class="text-sm text-sage" role="status" x-text="progress < 100 ? Math.round(progress) + '%' : messages.processing"></p></div>
            <p class="text-sm text-forest" role="status" x-text="status"></p>
            <div class="flex flex-wrap gap-3"><button class="button" type="submit" :disabled="!ready || busy || refreshing || !queued || invalid || needsRefresh || count >= 20"><span x-show="!busy">{{ __('carousel.upload') }}</span><span x-cloak x-show="busy">{{ __('carousel.uploading') }}</span></button><button type="button" class="secondary" x-cloak x-show="needsRefresh" @click="refresh()" :disabled="refreshing">{{ __('carousel.refresh') }}</button></div>
            <noscript><p class="text-sm text-danger">{{ __('carousel.javascript_required') }}</p></noscript>
        </form>
    @endcan
    <div x-ref="photos" class="mt-6">@include('admin.basecamps.carousel-images')</div>
</div>
@endsection
