@extends('layouts.admin')
@section('title', __('master.detail').' · '.$record->name)
@section('content')
    <x-admin.page-header :title="$record->name" :description="__('master.'.$resource)">
        <x-slot:actions>
            <a class="secondary" href="{{ route('admin.'.$resource.'.index') }}">{{ __('common.back') }}</a>
            @if ($resource === 'basecamps')<a class="secondary" href="{{ route('admin.basecamps.gallery', $record->id) }}">{{ __('gallery.title') }}</a><a class="secondary" href="{{ route('admin.basecamps.carousel', $record->id) }}">{{ __('carousel.title') }}</a>@endif
            @can('update', $record)<a class="button" href="{{ route('admin.'.$resource.'.edit', $record->id) }}">{{ __('common.edit') }}</a>@endcan
        </x-slot:actions>
    </x-admin.page-header>
    <section class="panel">
        <dl class="grid gap-5 sm:grid-cols-2">
            @foreach ($resource === 'mountains' ? ['code', 'name', 'description', 'elevation_meters'] : ['code', 'name', 'subdomain', 'address', 'latitude', 'longitude', 'contact_phone', 'daily_capacity'] as $field)
                <div><dt class="text-xs text-sage">{{ __('master.'.$field) }}</dt><dd class="mt-1 whitespace-pre-wrap break-words">{{ $record->{$field} ?? '—' }}</dd></div>
            @endforeach
            @if ($resource === 'basecamps')
                <div><dt class="text-xs text-sage">{{ __('master.mountain_id') }}</dt><dd class="mt-1">{{ $record->mountain->name }}</dd></div>
                <div><dt class="text-xs text-sage">{{ __('master.reservations_enabled') }}</dt><dd class="mt-1">{{ __($record->settings?->reservations_enabled ? 'master.reservations_on' : 'master.reservations_off') }}</dd></div>
            @endif
            <div><dt class="text-xs text-sage">{{ __('common.status') }}</dt><dd class="mt-1">{{ __('common.'.$record->status) }}</dd></div>
        </dl>
        <p class="mt-6 text-xs text-sage">{{ __('master.status_hint') }}</p>
    </section>
    @if ($basecamps !== null)
        <section class="panel mt-6">
            <h2 class="mb-4 text-lg font-semibold">{{ __('master.related_basecamps') }}</h2>
            <ul class="space-y-3">
                @forelse ($basecamps as $camp)
                    <li><a class="text-forest underline" href="{{ route('admin.basecamps.show', $camp->id) }}">{{ $camp->name }}</a> <span class="text-xs text-sage">{{ __('common.'.$camp->status) }}</span></li>
                @empty
                    <li class="text-sage">{{ __('common.no_records') }}</li>
                @endforelse
            </ul>
            <x-admin.pagination :records="$basecamps" />
        </section>
    @endif
@endsection
