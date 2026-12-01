import test from 'node:test';
import assert from 'node:assert/strict';
import { createGpxExplorer, projectPoint } from '../../resources/js/admin/gpx-explorer.js';

test('orbit projection uses height independently from ground position', () => {
  assert.deepEqual(projectPoint([1, 0, 2], 0, 0), [1, -2, 0]);
  const rotated = projectPoint([1, 0, 2], Math.PI / 2, 0);
  assert.ok(Math.abs(rotated[0]) < 1e-10);
  assert.equal(rotated[1], -2);
  assert.equal(rotated[2], 1);
  assert.ok(projectPoint([0, 1, 0], 0, Math.PI / 4)[1] > 0);
});

test('keyboard, drag and reset keep orbit controls within bounds', () => {
  const view = createGpxExplorer();
  view.draw = () => {};
  let scroll;
  view.$refs = { routeViewport: { scrollTo: value => { scroll = value; } } };
  let prevented = false;
  const press = key => view.key({ key, preventDefault: () => { prevented = true; } });
  for (let i = 0; i < 100; i++) { press('ArrowUp'); press('+'); }
  assert.equal(view.pitch, 1.45); assert.equal(view.zoom, 4); assert.equal(prevented, true);
  for (let i = 0; i < 100; i++) { press('ArrowDown'); press('-'); }
  assert.equal(view.pitch, .12); assert.equal(view.zoom, 1);
  view.pointerDown({ button: 0, clientX: 0, clientY: 0, pointerId: 1, currentTarget: { setPointerCapture() {} } });
  view.pointerMove({ clientX: 100, clientY: 100 });
  assert.ok(view.yaw > -.6);
  view.pointerUp(); const yaw = view.yaw;
  view.pointerMove({ clientX: 300, clientY: 300 }); assert.equal(view.yaw, yaw);
  press('Home'); assert.equal(view.yaw, -.6); assert.equal(view.pitch, .6); assert.equal(view.exaggeration, 2);
  assert.deepEqual(scroll, { top: 0, left: 0 });
});

test('viewer waits for child refs and draws finite 3D geometry, then cleans up', () => {
  const previous = { requestAnimationFrame: globalThis.requestAnimationFrame, cancelAnimationFrame: globalThis.cancelAnimationFrame, ResizeObserver: globalThis.ResizeObserver, window: globalThis.window };
  const queue = []; let disconnected = false, strokes = 0;
  const context = new Proxy({}, {
    get(target, key) {
      if (key === 'createRadialGradient') return () => ({ addColorStop() {} });
      return (...args) => {
        for (const value of args) if (typeof value === 'number') assert.ok(Number.isFinite(value), key);
        if (key === 'stroke') strokes++;
      };
    },
  });
  try {
    globalThis.requestAnimationFrame = callback => { callback(); return 1; };
    globalThis.cancelAnimationFrame = () => {};
    globalThis.ResizeObserver = class { observe() {} disconnect() { disconnected = true; } };
    globalThis.window = { devicePixelRatio: 2 };
    const view = createGpxExplorer();
    view.$nextTick = callback => queue.push(callback);
    view.$watch = () => {};
    view.init(); // Child refs are deliberately unavailable until the next tick.
    view.$refs = {
      sceneData: { textContent: JSON.stringify({ minimum: -10, maximum: 100, ground: [[[0,0,0],[100,100,0]]], routes: [[[0,0,-10,0],[100,100,100,140]]] }) },
      sceneCanvas: { clientWidth: 960, clientHeight: 500, getContext: () => context },
    };
    while (queue.length) queue.shift()();
    assert.equal(view.mode, '3d'); assert.ok(strokes > 0);
    view.destroy(); assert.equal(disconnected, true);
  } finally {
    Object.assign(globalThis, previous);
  }
});

test('profile selection snaps to real readings, clamps endpoints and supports keyboard', () => {
  const view = createGpxExplorer(); view.draw = () => {};
  const points = [[0, 0, 100, 0], [1, 1, 250, 400], [2, 2, 180, 1000]];
  view.profilePoints = points; view.profileDistance = 1000; view.selectedPoint = points[0];
  const svg = {
    getScreenCTM: () => ({ inverse: () => ({}) }),
    createSVGPoint() { return { x: 0, matrixTransform() { return { x: this.x }; } }; },
    setPointerCapture(id) { assert.equal(id, 7); },
  };
  const event = x => ({ currentTarget: svg, clientX: x, clientY: 0, button: 0, pointerId: 7, preventDefault() {} });
  view.profileDown(event(45 + 870 * .45)); assert.equal(view.selectedPoint, points[1]);
  view.profileMove(event(2000)); assert.equal(view.selectedPoint, points[2]);
  view.profileUp(); view.profileMove(event(0)); assert.equal(view.selectedPoint, points[2]);
  view.profileKey({ key: 'Home', preventDefault() {} }); assert.equal(view.selectedPoint, points[0]);
  view.profileKey({ key: 'ArrowLeft', preventDefault() {} }); assert.equal(view.selectedPoint, points[0]);
  view.profileKey({ key: 'ArrowRight', preventDefault() {} }); assert.equal(view.selectedPoint, points[1]);
  view.profileDown(event(-100)); assert.equal(view.selectedPoint, points[0]);
});
