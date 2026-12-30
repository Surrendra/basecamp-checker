import test from 'node:test';
import assert from 'node:assert/strict';
import { countClosures, filterTrails, findMountain, flattenTrails, rankByElevation, trailStatus } from '../src/lib/directory.ts';

const trail = (id, name, extra = {}) => ({
  id, code: `T-${id}`, name, description: null, distance_km: null, has_gpx: false,
  is_closed_now: false, upcoming_closures_count: 0, ...extra,
});
const camp = (id, name, subdomain, trails, address = null) => ({
  id, code: `B-${id}`, name, subdomain, description: null, address, phone: '0811', latitude: '-8.1',
  longitude: '115.1', primary_color: '#234b3c', trails_count: trails.length, active_closures_count: 0,
  regulations_count: 0, trails,
});
const mountain = (id, name, basecamps) => ({
  id, code: `M-${id}`, name, description: null, elevation_meters: null, basecamps_count: basecamps.length,
  trails_count: 0, basecamps,
});

const mountains = [
  mountain(1, 'Gunung Agung', [
    camp(10, 'Pasar Agung', 'pasar-agung', [
      trail(100, 'Jalur Selatan', { has_gpx: true }),
      trail(101, 'Jalur Puncak', { is_closed_now: true, upcoming_closures_count: 2 }),
    ], 'Selat, Karangasem'),
  ]),
  mountain(2, 'Gunung Batur', [
    camp(20, 'Toya Bungkah', 'toya', [trail(200, 'Jalur Kawah', { has_gpx: true, upcoming_closures_count: 1 })]),
  ]),
  mountain(12, 'Gunung Kosong', []),
];
const rows = flattenTrails(mountains);
const ids = (filters) => filterTrails(rows, { query: '', mountainId: null, gpxOnly: false, ...filters }).map((row) => row.id);

test('mountain lookup accepts only an exact id', () => {
  assert.equal(findMountain(mountains, '2')?.name, 'Gunung Batur');
  assert.equal(findMountain(mountains, '12')?.name, 'Gunung Kosong');
  for (const id of ['3', '0', '-1', '01', '1.0', ' 1', '1abc', '', 'agung']) {
    assert.equal(findMountain(mountains, id), null, id);
  }
});

test('flattening keeps the owning mountain and basecamp and omits contact data', () => {
  assert.deepEqual(rows.map((row) => [row.id, row.mountainId, row.subdomain]), [
    [100, 1, 'pasar-agung'], [101, 1, 'pasar-agung'], [200, 2, 'toya'],
  ]);
  for (const key of ['phone', 'latitude', 'longitude']) assert.equal(key in rows[0], false, key);
  assert.deepEqual(flattenTrails([]), []);
});

test('closure status prefers a current closure and counts trails, not periods', () => {
  assert.deepEqual(rows.map((row) => row.status), ['open', 'closed', 'scheduled']);
  assert.equal(trailStatus({ is_closed_now: false, upcoming_closures_count: 0 }), 'open');
  assert.deepEqual(countClosures(mountains[0].basecamps[0].trails), { closed: 1, scheduled: 0 });
  assert.deepEqual(countClosures([]), { closed: 0, scheduled: 0 });
});

test('elevation ranking sorts numerically and leaves out missing values', () => {
  const heights = { 1: '999.50', 2: '3014.00', 12: null };
  const input = mountains.map((item) => ({ ...item, elevation_meters: heights[item.id] }));
  assert.deepEqual(rankByElevation(input).map((item) => [item.id, item.meters]), [[2, 3014], [1, 999.5]]);
  assert.deepEqual(rankByElevation([{ ...mountains[0], elevation_meters: '0.00' }]), []);
});

test('text search ignores case and outer spaces across trail, basecamp, mountain and address', () => {
  assert.deepEqual(ids({ query: '  KAWAH ' }), [200]);
  assert.deepEqual(ids({ query: 't-101' }), [101]);
  assert.deepEqual(ids({ query: 'toya' }), [200]);
  assert.deepEqual(ids({ query: 'gunung agung' }), [100, 101]);
  assert.deepEqual(ids({ query: 'karangasem' }), [100, 101]);
});

test('mountain and GPX filters combine with search', () => {
  assert.deepEqual(ids({}), [100, 101, 200]);
  assert.deepEqual(ids({ mountainId: 1 }), [100, 101]);
  assert.deepEqual(ids({ gpxOnly: true }), [100, 200]);
  assert.deepEqual(ids({ mountainId: 1, gpxOnly: true, query: 'jalur' }), [100]);
});

test('filters without a match return an empty list', () => {
  assert.deepEqual(ids({ query: 'rinjani' }), []);
  assert.deepEqual(ids({ mountainId: 12 }), []);
  assert.deepEqual(ids({ mountainId: 2, query: 'puncak' }), []);
});
