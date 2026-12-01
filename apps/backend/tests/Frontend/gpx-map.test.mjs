import test from 'node:test';
import assert from 'node:assert/strict';
import { mountGpxMap } from '../../resources/js/admin/gpx-map.js';
import { createGpxExplorer } from '../../resources/js/admin/gpx-explorer.js';

function leafletStub() {
  const tiles = [], shapes = [], points = [], credits = [];
  const layers = new Set(); let zoom = 12, maximum = 19, removed = false, lastFit;
  const map = {
    attributionControl: { setPrefix(value) { credits.push(value); } },
    on() {}, off() {}, remove() { removed = true; },
    setMaxZoom(value) { maximum = value; zoom = Math.min(zoom, value); },
    getMaxZoom: () => maximum, getMinZoom: () => 2, getZoom: () => zoom,
    setZoom(value) { zoom = value; },
    invalidateSize() {}, hasLayer: layer => layers.has(layer), removeLayer(layer) { layers.delete(layer); },
    fitBounds(bounds, options) { lastFit = { bounds, options }; },
  };
  const control = () => ({ addTo() { return this; }, remove() {} });
  control.scale = control;
  const L = {
    map: () => map, control,
    featureGroup: () => ({ addTo() { return this; } }),
    latLngBounds: () => ({ extend(point) { points.push(point); }, isValid: () => points.length > 0 }),
    polyline: (segment, options) => { shapes.push({ segment, options }); return { addTo() {} }; },
    circleMarker: (point, options) => { shapes.push({ point, options }); return { addTo() {} }; },
    tileLayer: (url, options) => {
      const events = {}; const layer = {
        url, options, events, on(name, callback) { events[name] = callback; return this; }, off() { this.cleaned = true; },
        addTo() { layers.add(this); return this; }, redraw() { this.retried = true; },
      };
      tiles.push(layer); return layer;
    },
  };
  return { L, map, tiles, shapes, points, get fit() { return lastFit; }, get removed() { return removed; } };
}
const providers = {
  terrain: { url: 'https://terrain.test/{z}/{x}/{y}', max_zoom: 15 },
  topo: { url: 'https://example.test/topo/{z}/{x}/{y}', max_zoom: 17, attribution: 'Topo credit' },
  satellite: { url: 'https://example.test/satellite/{z}/{y}/{x}', max_zoom: 19, attribution: 'Satellite credit' },
};

test('maps fit actual geographic segments and switch a single attributed basemap', () => {
  const stub = leafletStub(); let errors = 0;
  const segments = [[[-8, 115], [-8.1, 115.1]], [[-8.2, 115.2]]];
  const view = mountGpxMap(stub.L, {}, segments, providers, { onTileError() { errors++; } });
  assert.deepEqual(stub.points, segments.flat());
  assert.equal(stub.fit.options.maxZoom, 15);
  assert.equal(stub.shapes.filter(shape => shape.segment).length, 2); // Two multi-polylines, preserving every segment break.
  assert.deepEqual(stub.shapes.find(shape => shape.segment).segment, segments);
  assert.equal(stub.shapes.filter(shape => shape.point).length, 2);
  view.setBase('topo'); assert.equal(stub.tiles[0].options.attribution, 'Topo credit');
  assert.equal(stub.tiles[0].options.referrerPolicy, 'strict-origin-when-cross-origin');
  view.setBase('topo'); assert.equal(stub.tiles.length, 1);
  const staleError = stub.tiles[0].events.tileerror;
  view.setBase('satellite'); assert.equal(stub.tiles[0].cleaned, true);
  assert.equal(stub.map.hasLayer(stub.tiles[0]), false); assert.equal(stub.map.hasLayer(stub.tiles[1]), true);
  staleError(); assert.equal(errors, 0);
  stub.tiles[1].events.tileerror(); assert.equal(errors, 1);
  view.retry(); assert.equal(stub.tiles[1].retried, true);
  for (let n = 0; n < 30; n++) view.zoomBy(1);
  assert.equal(stub.map.getZoom(), 19);
  view.setBase('topo'); assert.equal(stub.map.getZoom(), 17);
  view.suspend(); assert.equal(stub.map.hasLayer(stub.tiles.at(-1)), false);
  view.destroy(); assert.equal(stub.removed, true);
});

function explorerHarness(loadMap, loadSatellite) {
  const queue = [];
  const previous = { requestAnimationFrame: globalThis.requestAnimationFrame, cancelAnimationFrame: globalThis.cancelAnimationFrame, ResizeObserver: globalThis.ResizeObserver };
  globalThis.requestAnimationFrame = callback => { callback(); return 1; };
  globalThis.cancelAnimationFrame = () => {};
  globalThis.ResizeObserver = class { observe() {} disconnect() {} };
  const view = createGpxExplorer(loadMap, loadSatellite);
  view.$nextTick = callback => queue.push(callback); view.$watch = () => {};
  view.$refs = {
    sceneData: { textContent: JSON.stringify({ minimum: null, geo: [[[-8, 115]]] }) },
    mapData: { textContent: JSON.stringify(providers) },
    sceneCanvas: { getContext: () => null }, mapViewport: {}, routeViewport: { scrollTo() {} },
  };
  view.init(); while (queue.length) queue.shift()();
  return { view, cleanup() { view.destroy(); Object.assign(globalThis, previous); } };
}
const turn = () => new Promise(resolve => setImmediate(resolve));

test('online maps work without elevation and asynchronous switches use the latest selected layer', async () => {
  let resolve, creations = 0; const selections = [];
  const api = { setBase(mode) { selections.push(mode); }, suspend() {}, destroy() {}, fit() {}, zoomBy() {} };
  const pending = new Promise(done => { resolve = done; });
  const harness = explorerHarness(() => pending);
  try {
    assert.equal(harness.view.mode, 'topo'); assert.equal(harness.view.mapLoading, true);
    harness.view.mode = 'satellite'; await harness.view.syncMap();
    resolve({ createGpxMap() { creations++; return api; } }); await turn();
    assert.equal(creations, 1); assert.deepEqual(selections, ['satellite']);
    assert.equal(harness.view.mapMaxZoom, 19); assert.equal(harness.view.mapLoading, false);
  } finally { harness.cleanup(); }
});

test('map initialization errors offer retry without breaking the 2D fallback', async () => {
  const harness = explorerHarness(() => Promise.reject(new Error('offline')));
  try {
    await turn(); assert.equal(harness.view.mapError, true); assert.equal(harness.view.mapLoading, false);
    harness.view.mode = '2d'; await harness.view.syncMap(); assert.equal(harness.view.mapActive, false);
  } finally { harness.cleanup(); }
});

test('late dynamic imports do not create a map after component teardown', async () => {
  let resolve, creations = 0;
  const harness = explorerHarness(() => new Promise(done => { resolve = done; }));
  harness.cleanup(); resolve({ createGpxMap() { creations++; } }); await turn();
  assert.equal(creations, 0);
});


test('satellite 3D ignores stale imports when switching away', async () => {
  let resolve, creations = 0;
  const harness = explorerHarness(() => Promise.reject(new Error('offline')), () => new Promise(done => { resolve = done; }));
  try {
    harness.view.mode = 'satellite3d';
    const pending = harness.view.syncSatellite();
    harness.view.mode = '2d'; await harness.view.syncSatellite();
    resolve({ createSatellite3d() { creations++; } }); await pending;
    assert.equal(creations, 0);
    assert.equal(harness.view.satelliteLoading, false);
  } finally { harness.cleanup(); }
});
