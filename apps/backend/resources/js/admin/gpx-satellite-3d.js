// Loaded only on demand; the offline GPX renderer and Leaflet stay independent.
export async function createSatellite3d(element, segments, providers, callbacks) {
  const [maplibre, { default: workerUrl }] = await Promise.all([
    import('maplibre-gl'),
    import('maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url'),
    import('maplibre-gl/dist/maplibre-gl.css'),
  ]);
  // MapLibre 6 resolves its worker at runtime; Vite must bundle its shared imports.
  maplibre.setWorkerUrl(workerUrl);
  if (callbacks?.isActive && !callbacks.isActive()) return null;
  return mountSatellite3d(maplibre, element, segments, providers, callbacks);
}

export function satelliteStyle(segments, providers) {
  const lines = segments.filter(segment => segment.length > 1).map(segment => segment.map(([lat, lon]) => [lon, lat]));
  return {
    version: 8,
    sources: {
      imagery: { type: 'raster', tiles: [providers.satellite.url], tileSize: 256, maxzoom: providers.satellite.max_zoom, attribution: providers.satellite.attribution },
      terrain: { type: 'raster-dem', tiles: [providers.terrain.url], tileSize: 256, maxzoom: providers.terrain.max_zoom, encoding: 'terrarium', attribution: providers.terrain.attribution },
      route: { type: 'geojson', data: { type: 'Feature', properties: {}, geometry: { type: 'MultiLineString', coordinates: lines } } },
      selection: { type: 'geojson', data: { type: 'FeatureCollection', features: [] } },
    },
    terrain: { source: 'terrain', exaggeration: 1.5 },
    layers: [
      { id: 'imagery', type: 'raster', source: 'imagery' },
      { id: 'route-casing', type: 'line', source: 'route', paint: { 'line-color': '#fff', 'line-width': 7 } },
      { id: 'route', type: 'line', source: 'route', paint: { 'line-color': '#e26938', 'line-width': 4 } },
      { id: 'selection', type: 'circle', source: 'selection', paint: { 'circle-radius': 8, 'circle-color': '#fff', 'circle-stroke-color': '#e26938', 'circle-stroke-width': 3 } },
    ],
  };
}

export function mountSatellite3d(L, element, segments, providers, callbacks = {}) {
  const points = segments.flat();
  const bounds = new L.LngLatBounds();
  points.forEach(([lat, lon]) => bounds.extend([lon, lat]));
  const map = new L.Map({
    container: element, style: satelliteStyle(segments, providers),
    center: points.length ? [points[0][1], points[0][0]] : [0, 0],
    zoom: 12, minZoom: 2, maxZoom: providers.satellite.max_zoom, pitch: 60, maxPitch: 80,
    scrollZoom: false, attributionControl: { compact: true },
  });
  let disposed = false, ready = false, selected = null;
  const select = () => {
    if (!ready || !selected || disposed) return;
    map.getSource('selection').setData({ type: 'Feature', properties: {}, geometry: { type: 'Point', coordinates: [selected[1], selected[0]] } });
  };
  const fit = () => {
    if (points.length) map.fitBounds(bounds, { padding: 55, maxZoom: 15, pitch: 60, bearing: 0, duration: 0 });
  };
  try {
    map.addControl(new L.NavigationControl({ visualizePitch: true }), 'top-right');
    map.addControl(new L.ScaleControl({ unit: 'metric' }), 'bottom-left');
    map.on('load', () => { if (!disposed) { ready = true; select(); callbacks.onReady?.(); } });
    map.on('error', () => { if (!disposed) callbacks.onError?.(); });
    map.on('zoomend', () => { if (!disposed) callbacks.onZoom?.(map.getZoom()); });
    fit();
    return {
      selectPoint(point) { selected = point; select(); },
      fit,
      resize() { if (!disposed) map.resize(); },
      zoomBy(direction) { if (!disposed) map.setZoom(Math.max(2, Math.min(providers.satellite.max_zoom, map.getZoom() + direction))); },
      rotate(direction) { map.easeTo({ bearing: map.getBearing() + direction * 20, duration: 200 }); },
      tilt(direction) { map.easeTo({ pitch: Math.max(0, Math.min(80, map.getPitch() + direction * 10)), duration: 200 }); },
      destroy() { disposed = true; map.remove(); },
    };
  } catch (error) { map.remove(); throw error; }
}
