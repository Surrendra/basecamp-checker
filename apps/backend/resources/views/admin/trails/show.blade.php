@extends('layouts.admin')
@section('title', __('trails.'.$resource))
@section('content')
<x-admin.page-header :title="__('trails.'.$resource)" :description="__('trails.hint')"><x-slot:actions><a class="secondary" href="{{ route('admin.'.$resource.'.index') }}">{{ __('common.back') }}</a>@include('admin.trails.actions')</x-slot:actions></x-admin.page-header>
<section class="panel"><dl class="grid gap-5 sm:grid-cols-2">
@foreach (array_merge($service->columns($resource),$resource === 'trails' ? ['description'] : []) as $field)<div><dt class="text-sm text-sage">{{ __('trails.'.$field) }}</dt><dd class="whitespace-pre-wrap break-words">{{ $service->value($record,$field) }}</dd></div>@endforeach
</dl><p class="mt-6 text-sm text-sage">{{ __('trails.semantics') }}</p></section>
@if ($resource === 'trails')
<section id="gpx" class="panel mt-6" x-data="{{ $gpx ? 'gpxExplorer' : '{}' }}">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <span class="flex size-11 items-center justify-center rounded-xl bg-forest/10 text-forest"><x-admin.icon name="mountain" class="size-6" /></span>
            <div><p class="eyebrow mb-1">{{ __('trails.gpx_explorer') }}</p><h2 class="text-lg font-semibold">{{ $record->name }}</h2></div>
        </div>
        @if ($gpx)<a class="secondary" href="{{ route('admin.trails.gpx', $record->id) }}"><x-admin.icon name="download" class="size-4" />{{ __('trails.gpx_download') }}</a>@endif
    </div>
    @if ($gpx)
        <script type="application/json" x-ref="sceneData">{!! json_encode($gpx['scene'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
        <script type="application/json" x-ref="mapData">{!! json_encode(config('trails.maps'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
        <div class="gpx-explorer">
            <div class="gpx-toolbar">
                <div class="gpx-view-switch" role="group" aria-label="{{ __('trails.gpx_view_mode') }}">
                    <button type="button" :class="{ 'is-active': mode === 'topo' }" @click="mode = 'topo'" :aria-pressed="mode === 'topo'">{{ __('trails.gpx_topo') }}</button>
                    <button type="button" :class="{ 'is-active': mode === 'satellite' }" @click="mode = 'satellite'" :aria-pressed="mode === 'satellite'">{{ __('trails.gpx_satellite') }}</button>
                    <button type="button" :class="{ 'is-active': satelliteActive }" @click="mode = 'satellite3d'" :aria-pressed="satelliteActive">{{ __('trails.gpx_satellite_3d') }}</button>
                    <button type="button" :class="{ 'is-active': mode === '3d' }" @click="mode = '3d'" :aria-pressed="mode === '3d'" @disabled($gpx['elevation']['readings'] === 0)>{{ __('trails.gpx_3d') }}</button>
                    <button type="button" :class="{ 'is-active': mode === '2d' }" @click="mode = '2d'" :aria-pressed="mode === '2d'">{{ __('trails.gpx_2d') }}</button>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" class="gpx-control" @click="zoomBy(-1)" :disabled="satelliteActive ? satelliteLoading || satelliteError || satelliteZoom <= 2 : (mapActive ? mapLoading || mapError || mapZoom <= 2 : zoom <= 1)" aria-label="{{ __('trails.gpx_zoom_out') }}">−</button>
                    <span class="w-14 text-center text-xs font-semibold tabular-nums" x-text="satelliteActive ? 'Z ' + satelliteZoom.toFixed(1) : (mapActive ? 'Z ' + mapZoom : Math.round(zoom * 100) + '%')">100%</span>
                    <button type="button" class="gpx-control" @click="zoomBy(1)" :disabled="satelliteActive ? satelliteLoading || satelliteError || satelliteZoom >= {{ config('trails.maps.satellite.max_zoom') }} : (mapActive ? mapLoading || mapError || mapZoom >= mapMaxZoom : zoom >= 4)" aria-label="{{ __('trails.gpx_zoom_in') }}">+</button>
                    <span class="mx-2 h-5 w-px bg-line"></span>
                    <button type="button" class="gpx-control gpx-fit" @click="reset()">{{ __('trails.gpx_reset') }}</button>
                </div>
            </div>
            <div class="gpx-stage">
                <div class="gpx-map-stage" x-show="mapActive" x-cloak>
                    <div x-ref="mapViewport" class="gpx-map-viewport" role="region" aria-label="{{ __('trails.gpx_map_label') }}"></div>
                    <div class="gpx-map-status" x-show="mapLoading" x-cloak role="status">{{ __('trails.gpx_map_loading') }}</div>
                </div>
                <div class="gpx-map-stage" x-show="satelliteActive" x-cloak>
                    <div x-ref="satelliteViewport" class="gpx-map-viewport" role="region" aria-label="{{ __('trails.gpx_satellite_3d') }}"></div>
                    <div class="gpx-map-status" x-show="satelliteLoading" role="status">{{ __('trails.gpx_map_loading') }}</div>
                    <div class="absolute bottom-14 left-3 z-10 flex gap-1 rounded-xl bg-white/90 p-1">
                        <button type="button" class="gpx-control" @click="rotateSatellite(-1)" :disabled="satelliteLoading || satelliteError" aria-label="{{ __('trails.gpx_rotate_left') }}">↶</button>
                        <button type="button" class="gpx-control" @click="rotateSatellite(1)" :disabled="satelliteLoading || satelliteError" aria-label="{{ __('trails.gpx_rotate_right') }}">↷</button>
                        <button type="button" class="gpx-control" @click="tiltSatellite(1)" :disabled="satelliteLoading || satelliteError" aria-label="{{ __('trails.gpx_tilt_up') }}">↑</button>
                        <button type="button" class="gpx-control" @click="tiltSatellite(-1)" :disabled="satelliteLoading || satelliteError" aria-label="{{ __('trails.gpx_tilt_down') }}">↓</button>
                    </div>
                </div>
                <div class="gpx-3d-stage" x-show="mode === '3d'" x-cloak>
                    <canvas x-ref="sceneCanvas" class="gpx-3d-canvas" tabindex="0" role="img" aria-label="{{ __('trails.gpx_3d_controls') }}"
                        @pointerdown="pointerDown($event)" @pointermove="pointerMove($event)" @pointerup="pointerUp()" @pointercancel="pointerUp()" @lostpointercapture="pointerUp()" @keydown="key($event)">{{ __('trails.gpx_3d_controls') }}</canvas>
                    <div class="gpx-3d-heading"><span class="gpx-3d-dot"></span>{{ __('trails.gpx_3d') }}<small>{{ __('trails.gpx_3d_hint') }}</small></div>
                    <div class="gpx-3d-settings">
                        <label for="gpx-height">{{ __('trails.gpx_height_scale') }} <strong x-text="exaggeration + '×'">2×</strong></label>
                        <input id="gpx-height" type="range" min="1" max="5" step="0.5" x-model.number="exaggeration">
                        <div class="flex justify-between gap-2"><button type="button" class="gpx-orbit-button" @click="yaw -= 0.3" aria-label="{{ __('trails.gpx_rotate_left') }}">↶</button><button type="button" class="gpx-orbit-button" @click="pitch = Math.min(1.45, pitch + 0.15)" aria-label="{{ __('trails.gpx_tilt_up') }}">↑</button><button type="button" class="gpx-orbit-button" @click="pitch = Math.max(0.12, pitch - 0.15)" aria-label="{{ __('trails.gpx_tilt_down') }}">↓</button><button type="button" class="gpx-orbit-button" @click="yaw += 0.3" aria-label="{{ __('trails.gpx_rotate_right') }}">↷</button></div>
                    </div>
                    <p class="gpx-3d-help">{{ __('trails.gpx_3d_controls') }}</p>
                </div>
                <div class="gpx-compass" x-show="mode === '2d'" aria-label="{{ __('trails.gpx_north') }}"><span>{{ __('trails.gpx_north_short') }}</span><svg viewBox="0 0 24 32" width="20" height="28" aria-hidden="true"><path d="M12 1 22 29 12 23Z" fill="#234b3c"/><path d="M12 1 2 29 12 23Z" fill="#b6c7b8"/></svg></div>
                <div x-ref="routeViewport" x-show="mode === '2d'" class="gpx-viewport" tabindex="0" role="region" aria-label="{{ __('trails.gpx_view') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="-50 -45 1060 650" class="gpx-drawing" :style="{ width: (zoom * 100) + '%', maxWidth: 'none' }" role="img" aria-label="{{ __('trails.gpx_view') }}">
                        <title>{{ __('trails.gpx_view') }} — {{ $record->name }}</title>
                        <defs>
                            <pattern id="gpx-grid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M 40 0 L 0 0 0 40" fill="none" stroke="#234b3c" stroke-opacity="0.07" stroke-width="1"/></pattern>
                            <radialGradient id="gpx-surface"><stop stop-color="#f9fcf8"/><stop offset="1" stop-color="#e8efe5"/></radialGradient>
                            <linearGradient id="gpx-route" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="960" y2="560"><stop stop-color="#16835d"/><stop offset="1" stop-color="#234b3c"/></linearGradient>
                        </defs>
                        <rect x="-50" y="-45" width="1060" height="650" fill="url(#gpx-surface)"/>
                        <rect x="-50" y="-45" width="1060" height="650" fill="url(#gpx-grid)"/>
                        @foreach ($gpx['lines'] as $line)
                            <polyline points="{{ $line }}" class="gpx-route-shadow" />
                            <polyline points="{{ $line }}" class="gpx-route-casing" />
                            <polyline points="{{ $line }}" class="gpx-route-line" />
                        @endforeach
                        @foreach ($gpx['lines'] as $line)
                            @php
                                $points = explode(' ', $line);
                                $first = explode(',', $points[0]);
                                $last = explode(',', $points[count($points) - 1]);
                            @endphp
                            <circle cx="{{ $first[0] }}" cy="{{ $first[1] }}" r="15" fill="#16835d" fill-opacity="0.15" />
                            <circle cx="{{ $first[0] }}" cy="{{ $first[1] }}" r="8" fill="#16835d" stroke="white" stroke-width="3" />
                            @if (count($points) > 1)
                                <circle cx="{{ $last[0] }}" cy="{{ $last[1] }}" r="11" fill="#c5a46d" stroke="white" stroke-width="3" />
                                <path d="M {{ $last[0] - 3 }} {{ $last[1] - 4 }} l 6 0 l 0 6 l -6 0 Z" fill="#ffffff" />
                            @endif
                        @endforeach
                    </svg>
                </div>
                <div class="gpx-map-caption" x-show="mode === '2d'">{{ __('trails.gpx_diagram') }}</div>
            </div>
            @if ($gpx['elevation']['readings'] > 0)
                <div class="gpx-profile">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><h3 class="font-semibold">{{ __('trails.gpx_profile') }}</h3><span class="text-xs text-sage">{{ __('trails.gpx_coverage', ['count' => $gpx['elevation']['readings'], 'total' => $gpx['count']]) }}</span></div>
                    <div class="mb-3 flex flex-wrap gap-5 text-sm tabular-nums" x-show="selectedPoint" x-cloak>
                        <span>{{ __('trails.distance_km') }}: <strong x-text="((selectedPoint?.[3] ?? 0) / 1000).toFixed(2) + ' km'"></strong></span>
                        <span>{{ __('trails.gpx_selected_elevation') }}: <strong x-text="(selectedPoint?.[2] ?? 0).toFixed(1) + ' m'"></strong></span>
                    </div>
                    <p id="gpx-profile-help" class="mb-2 text-xs text-sage">{{ __('trails.gpx_profile_interaction') }}</p>
                    <svg viewBox="0 0 960 190" class="w-full cursor-ew-resize touch-none" role="slider" tabindex="0"
                        aria-label="{{ __('trails.gpx_profile') }}" aria-describedby="gpx-profile-help" aria-valuemin="0"
                        :aria-valuemax="profileDistance" :aria-valuenow="selectedPoint?.[3] ?? 0"
                        :aria-valuetext="((selectedPoint?.[3] ?? 0) / 1000).toFixed(2) + ' km, ' + (selectedPoint?.[2] ?? 0).toFixed(1) + ' m'"
                        @pointerdown="profileDown($event)" @pointermove="profileMove($event)" @pointerup="profileUp()"
                        @pointercancel="profileUp()" @lostpointercapture="profileUp()" @keydown="profileKey($event)">
                        <defs><linearGradient id="gpx-profile-fill" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#16835d" stop-opacity="0.25"/><stop offset="1" stop-color="#16835d" stop-opacity="0.02"/></linearGradient></defs>
                        @foreach ([35, 95, 155] as $y)<path d="M45 {{ $y }} H915" stroke="#e4eae3" stroke-dasharray="4 6"/>@endforeach
                        @foreach ($gpx['elevation']['profiles'] as $profile)
                            @php($profilePoints = explode(' ', $profile))
                            @php($profileFirst = explode(',', $profilePoints[0]))
                            @php($profileLast = explode(',', $profilePoints[count($profilePoints) - 1]))
                            <polygon points="{{ $profileFirst[0] }},155 {{ $profile }} {{ $profileLast[0] }},155" fill="url(#gpx-profile-fill)"/>
                            <polyline points="{{ $profile }}" fill="none" stroke="#16835d" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
                            <circle cx="{{ $profileFirst[0] }}" cy="{{ $profileFirst[1] }}" r="2.5" fill="#16835d"/>
                        @endforeach
                        <g x-show="selectedPoint" x-cloak pointer-events="none">
                            <path :d="'M' + profileX + ' 30 V155'" stroke="#e26938" stroke-dasharray="4 4"/>
                            <circle :cx="profileX" :cy="profileY" r="7" fill="white" stroke="#e26938" stroke-width="3"/>
                        </g>
                        <g fill="#64766a" font-size="12"><text x="45" y="20">{{ number_format($gpx['elevation']['maximum'], 1) }} m</text><text x="45" y="178">0 km</text><text x="915" y="178" text-anchor="end">{{ number_format($gpx['elevation']['distance_km'], 2) }} km</text><text x="915" y="20" text-anchor="end">{{ __('trails.gpx_low') }} {{ number_format($gpx['elevation']['minimum'], 1) }} m</text></g>
                    </svg>
                    <p class="mt-2 text-xs text-sage">{{ __('trails.gpx_elevation_method') }}</p>
                    @if ($gpx['elevation']['partial'])<p class="mt-2 text-sm text-warning">{{ __('trails.gpx_partial_elevation') }}</p>@endif
                </div>
            @else
                <p class="gpx-elevation-notice">{{ __('trails.gpx_no_elevation') }}</p>
            @endif
            <div class="gpx-footer">
                <div class="flex flex-wrap items-center gap-5 text-xs font-medium"><span class="flex items-center gap-2"><span class="size-2.5 rounded-full bg-success ring-4 ring-success/10"></span>{{ __('trails.gpx_start') }}</span><span class="flex items-center gap-2"><span class="size-2.5 rounded-full bg-gold ring-4 ring-gold/15"></span>{{ __('trails.gpx_finish') }}</span></div>
                <span class="text-xs text-sage">{{ __('trails.gpx_explore_hint') }}</span>
            </div>
        </div>
        <div class="gpx-map-notice" x-show="mapActive && (mapError || tileError)" x-cloak role="status">
            <span>{{ __('trails.gpx_map_error') }}</span>
            <div class="flex flex-wrap gap-2"><button type="button" class="secondary" @click="retryMap()">{{ __('trails.gpx_map_retry') }}</button><button type="button" class="secondary" @click="mode = '2d'">{{ __('trails.gpx_2d') }}</button></div>
        </div>
        <div class="gpx-map-notice" x-show="satelliteActive && satelliteError" x-cloak role="status">
            <span>{{ __('trails.gpx_satellite_3d_error') }}</span>
            <div class="flex flex-wrap gap-2"><button type="button" class="secondary" @click="retrySatellite()">{{ __('trails.gpx_map_retry') }}</button><button type="button" class="secondary" @click="mode = 'satellite'">{{ __('trails.gpx_satellite') }}</button></div>
        </div>
        <p class="mt-3 text-xs text-sage" x-show="satelliteActive" x-cloak>{{ __('trails.gpx_satellite_3d_hint') }}</p>
        <p class="mt-3 text-xs text-sage" x-show="mapActive">{{ __('trails.gpx_map_hint') }}</p>
        <div class="gpx-elevation-stats">
            @foreach (['gain' => 'gpx_gain', 'loss' => 'gpx_loss', 'minimum' => 'gpx_minimum', 'maximum' => 'gpx_maximum'] as $metric => $label)
                <div class="gpx-elevation-stat {{ $metric === 'gain' ? 'gpx-stat-gain' : ($metric === 'loss' ? 'gpx-stat-loss' : '') }}">
                    <p>{{ __('trails.'.$label) }}</p>
                    <strong>{{ $gpx['elevation'][$metric] !== null ? number_format($gpx['elevation'][$metric], 1) : '—' }} <small>m</small></strong>
                </div>
            @endforeach
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            @foreach (['gpx_points' => number_format($gpx['count']), 'gpx_segments' => count($gpx['lines']), 'distance_km' => $record->distance_km ?? '—'] as $label => $value)
                <div class="rounded-xl border border-line bg-sidebar px-4 py-3"><p class="text-xs text-sage">{{ __('trails.'.$label) }}</p><p class="mt-1 text-lg font-semibold tabular-nums">{{ $value }}</p></div>
            @endforeach
        </div>
    @else
        <div class="rounded-xl border border-dashed border-line bg-sidebar px-6 py-12 text-center"><x-admin.icon name="mountain" class="mx-auto mb-3 size-9 text-sage" /><p class="text-sage">{{ __('trails.gpx_empty') }}</p></div>
    @endif
</section>
@endif
@if ($reservationConflicts !== null && $reservationConflicts->total())
<section class="panel mt-6 border-warning"><h2 class="text-lg font-semibold">{{ __('reservations.closure_conflicts') }}</h2><p class="mt-2 text-sm text-sage">{{ __('reservations.closure_warning') }}</p><ul class="mt-4 space-y-2">@foreach($reservationConflicts as $conflict)<li><a class="underline" href="{{ route('admin.reservations.show',$conflict->id) }}">{{ $conflict->code }}</a> · {{ $conflict->participants_count }}</li>@endforeach</ul><x-admin.pagination :records="$reservationConflicts" /></section>
@endif
@foreach ($related as $child=>$rows)
<section class="panel mt-6"><h2 class="mb-4 text-lg">{{ __('trails.'.$child) }}</h2><ul class="space-y-3">
@forelse ($rows as $row)<li><a class="underline" href="{{ route('admin.'.$child.'.show',$row->id) }}">{{ $child === 'trail_quotas' ? $service->value($row,'quota_date').' · '.$row->capacity : $service->value($row,'starts_at').' – '.$service->value($row,'ends_at') }}</a></li>@empty<li>{{ __('common.no_records') }}</li>@endforelse
</ul><x-admin.pagination :records="$rows" /></section>
@endforeach
@endsection
