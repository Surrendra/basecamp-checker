// Leaflet is loaded only for online map modes; 2D/3D previews work without tile access.
export async function createGpxMap(element, segments, providers, callbacks = {}) {
  const { default: L } = await import('leaflet');
  return mountGpxMap(L, element, segments, providers, callbacks);
}

export function mountGpxMap(L, element, segments, providers, callbacks = {}) {
  const map = L.map(element, {
    zoomControl: false, attributionControl: true, preferCanvas: true,
    scrollWheelZoom: false, minZoom: 2, maxZoom: 19,
  });
  let selection, base, active, logo, disposed = false;
  try {
    const route = L.featureGroup().addTo(map);
    const bounds = L.latLngBounds([]);
    const geographicRoutes = segments.filter(segment => segment.length);
    for (const segment of geographicRoutes) segment.forEach(point => bounds.extend(point));
    if (geographicRoutes.length) {
      // One multi-polyline keeps all segment breaks without thousands of separate layers.
      L.polyline(geographicRoutes, { color: '#fff', weight: 8, opacity: .9, interactive: false }).addTo(route);
      L.polyline(geographicRoutes, { color: '#e26938', weight: 4, opacity: 1, interactive: false }).addTo(route);
      const first = geographicRoutes[0][0];
      const lastSegment = geographicRoutes[geographicRoutes.length - 1];
      const last = lastSegment[lastSegment.length - 1];
      L.circleMarker(first, { radius: 6, color: '#fff', weight: 3, fillColor: '#16835d', fillOpacity: 1 }).addTo(route);
      if (geographicRoutes.length > 1 || lastSegment.length > 1) L.circleMarker(last, { radius: 6, color: '#fff', weight: 3, fillColor: '#c5a46d', fillOpacity: 1 }).addTo(route);
    }
    L.control.scale({ imperial: false, position: 'bottomleft' }).addTo(map);
    // Provider links are server-owned; route metadata is never interpreted as HTML.
    map.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
    map.on('zoomend', () => callbacks.onZoom?.(map.getZoom()));
    const fit = () => {
      if (bounds.isValid()) map.fitBounds(bounds, { padding: [36, 36], maxZoom: Math.min(15, map.getMaxZoom()), animate: false });
    };
    fit();
    return {
      selectPoint(point) {
        if (disposed) return;
        if (selection) selection.setLatLng(point);
        else selection = L.circleMarker(point, { radius: 9, color: '#e26938', weight: 4, fillColor: '#fff', fillOpacity: 1, interactive: false }).addTo(map);
        selection.bringToFront();
      },
      setBase(mode) {
        if (disposed || !providers[mode]) return;
        const provider = providers[mode];
        if (active !== mode || !base) {
          const next = L.tileLayer(provider.url, {
            maxZoom: provider.max_zoom, minZoom: 2, attribution: provider.attribution,
            referrerPolicy: 'strict-origin-when-cross-origin', keepBuffer: 1, updateWhenIdle: true,
          });
          next.on('tileerror', () => { if (base === next && !disposed) callbacks.onTileError?.(); });
          if (base) { base.off(); map.removeLayer(base); }
          if (logo) { logo.remove(); logo = null; }
          active = mode;
          base = next;
          map.setMaxZoom(provider.max_zoom);
          base.addTo(map);
          if (provider.logo_url) {
            logo = L.control({ position: 'bottomleft' });
            logo.onAdd = () => {
              const link = L.DomUtil.create('a', 'gpx-provider-logo');
              link.href = provider.logo_link;
              link.target = '_blank'; link.rel = 'noopener noreferrer';
              const image = L.DomUtil.create('img', '', link);
              image.src = provider.logo_url; image.alt = 'Top-O-Map';
              image.referrerPolicy = 'strict-origin-when-cross-origin';
              L.DomEvent.disableClickPropagation(link);
              return link;
            };
            logo.addTo(map);
          }
        } else if (!map.hasLayer(base)) {
          base.addTo(map);
        }
        map.invalidateSize({ pan: false });
        callbacks.onZoom?.(map.getZoom());
      },
      suspend() {
        if (base && map.hasLayer(base)) map.removeLayer(base);
        if (logo) { logo.remove(); logo = null; }
        active = null;
      },
      fit,
      resize() { if (!disposed) map.invalidateSize({ pan: false }); },
      zoomBy(direction) { map.setZoom(Math.min(map.getMaxZoom(), Math.max(map.getMinZoom(), map.getZoom() + direction))); },
      retry() { base?.redraw(); },
      destroy() { disposed = true; base?.off(); map.off(); map.remove(); },
    };
  } catch (error) {
    map.remove();
    throw error;
  }
}
