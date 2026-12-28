import type { Geometry, MapProviders } from "@/lib/portal-types";

export async function mountSatelliteMap(
  element: HTMLDivElement,
  geometry: Geometry,
  providers: MapProviders,
  isActive: () => boolean,
  onReady: () => void,
  onError: () => void,
) {
  const L = await import("maplibre-gl");
  if (!isActive()) return null;
  L.setWorkerUrl(new URL("maplibre-gl/dist/maplibre-gl-worker.mjs", import.meta.url).toString());
  const terrain = providers.terrain;
  if (!terrain) throw new Error("Terrain provider unavailable");
  const lines = geometry.segments.map(segment => segment.map(([lat, lon]) => [lon, lat] as [number, number]));
  const points = lines.flat();
  const bounds = new L.LngLatBounds();
  points.forEach(point => bounds.extend(point));
  const map = new L.Map({
    container: element,
    center: points[0] ?? [0, 0],
    zoom: 12, minZoom: 2, maxZoom: providers.satellite.max_zoom,
    pitch: 60, maxPitch: 80, scrollZoom: false,
    attributionControl: { compact: true },
    style: {
      version: 8,
      sources: {
        imagery: { type: "raster", tiles: [providers.satellite.url], tileSize: 256, maxzoom: providers.satellite.max_zoom, attribution: providers.satellite.attribution },
        terrain: { type: "raster-dem", tiles: [terrain.url], tileSize: 256, maxzoom: terrain.max_zoom, encoding: "terrarium", attribution: terrain.attribution },
        route: { type: "geojson", data: { type: "Feature", properties: {}, geometry: { type: "MultiLineString", coordinates: lines.filter(line => line.length > 1) } } },
        endpoints: { type: "geojson", data: { type: "FeatureCollection", features: points.length ? [
          { type: "Feature", properties: { color: "#16835d" }, geometry: { type: "Point", coordinates: points[0] } },
          { type: "Feature", properties: { color: "#c5a46d" }, geometry: { type: "Point", coordinates: points[points.length - 1] } },
        ] : [] } },
      },
      terrain: { source: "terrain", exaggeration: 1.5 },
      layers: [
        { id: "imagery", type: "raster", source: "imagery" },
        { id: "route-casing", type: "line", source: "route", paint: { "line-color": "#fff", "line-width": 8 } },
        { id: "route", type: "line", source: "route", paint: { "line-color": "#df733e", "line-width": 4 } },
        { id: "endpoints", type: "circle", source: "endpoints", paint: { "circle-radius": 6, "circle-color": ["get", "color"], "circle-stroke-color": "#fff", "circle-stroke-width": 3 } },
      ],
    },
  });
  try {
    const fit = () => { if (!bounds.isEmpty()) map.fitBounds(bounds, { padding: 55, maxZoom: 15, pitch: 60, bearing: 0, duration: 0 }); };
    map.addControl(new L.NavigationControl({ visualizePitch: true }), "top-right");
    map.addControl(new L.ScaleControl({ unit: "metric" }), "bottom-left");
    map.on("load", () => { if (isActive()) onReady(); });
    map.on("error", () => { if (isActive()) onError(); });
    fit();
    const observer = new ResizeObserver(() => map.resize());
    observer.observe(element);
    return {
      zoomIn: () => map.zoomIn(), zoomOut: () => map.zoomOut(), fit,
      rotate: (direction: number) => map.easeTo({ bearing: map.getBearing() + direction * 20, duration: 200 }),
      tilt: (direction: number) => map.easeTo({ pitch: Math.max(0, Math.min(80, map.getPitch() + direction * 10)), duration: 200 }),
      destroy: () => { observer.disconnect(); map.remove(); },
    };
  } catch (error) { map.remove(); throw error; }
}
