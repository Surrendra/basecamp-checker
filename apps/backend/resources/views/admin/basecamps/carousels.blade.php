@extends('layouts.admin')
@section('title', __('carousel.title'))
@section('content')
<x-admin.page-header :title="__('carousel.title')" :description="__('carousel.description')" />
<section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    @forelse ($camps as $camp)
        <article class="panel space-y-4">
            <h2 class="text-lg font-semibold">{{ $camp->name }}</h2>
            <p class="text-sm text-sage">{{ __('carousel.count', ['count' => $camp->carousel_images_count]) }}</p>
            <a class="secondary" href="{{ route('admin.basecamps.carousel', $camp->id) }}">{{ __('carousel.manage') }}</a>
        </article>
    @empty
        <p class="panel text-sage">{{ __('carousel.no_basecamps') }}</p>
    @endforelse
</section>
<x-admin.pagination :records="$camps" />
@endsection
