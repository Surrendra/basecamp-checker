import test from 'node:test';
import assert from 'node:assert/strict';
import { satelliteStyle, mountSatellite3d } from '../../resources/js/admin/gpx-satellite-3d.js';

const providers = {
  satellite: { url: 'https://imagery.test/{z}/{y}/{x}', max_zoom: 19, attribution: 'Imagery' },
  terrain: { url: 'https://terrain.test/{z}/{x}/{y}', max_zoom: 15, attribution: 'Terrain' },
};
const segments = [[[-8, 115], [-8.1, 115.1]], [[-9, 116]], [[-10, 117], [-10.1, 117.1]]];

test('satellite terrain style uses real DEM and preserves separate GPX segments', () => {
  const style = satelliteStyle(segments, providers);
  assert.equal(style.sources.terrain.type, 'raster-dem');
  assert.equal(style.sources.terrain.encoding, 'terrarium');
  assert.equal(style.terrain.source, 'terrain');
  assert.equal(style.sources.imagery.attribution, 'Imagery');
  assert.deepEqual(style.sources.route.data.geometry.coordinates, [[[115, -8], [115.1, -8.1]], [[117, -10], [117.1, -10.1]]]);
});

test('terrain viewer queues selection until load, bounds controls, and tears down', () => {
  let map, ready = 0, removed = false, selected;
  const events = {};
  const L = {
    LngLatBounds: class { extend() {} }, NavigationControl: class {}, ScaleControl: class {},
    Map: class {
      constructor(options) { map = this; this.options = options; this.zoom = 12; }
      addControl() {} on(name, callback) { events[name] = callback; }
      fitBounds(bounds, options) { this.fit = options; }
      getSource() { return { setData(data) { selected = data; } }; }
      getZoom() { return this.zoom; } setZoom(value) { this.zoom = value; }
      getPitch() { return 78; } getBearing() { return 0; }
      easeTo(value) { this.camera = value; } resize() {} remove() { removed = true; }
    },
  };
  const view = mountSatellite3d(L, {}, segments, providers, { onReady() { ready++; } });
  view.selectPoint([-8.1, 115.1]); assert.equal(selected, undefined);
  events.load(); assert.equal(ready, 1); assert.deepEqual(selected.geometry.coordinates, [115.1, -8.1]);
  for (let i = 0; i < 30; i++) view.zoomBy(1);
  assert.equal(map.zoom, 19);
  view.tilt(1); assert.equal(map.camera.pitch, 80);
  view.rotate(-1); assert.equal(map.camera.bearing, -20);
  view.fit(); assert.equal(map.fit.pitch, 60);
  view.destroy(); assert.equal(removed, true);
  events.load(); assert.equal(ready, 1);
});
