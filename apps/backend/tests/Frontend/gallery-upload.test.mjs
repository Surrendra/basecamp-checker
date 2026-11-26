import test from "node:test";
import assert from "node:assert/strict";
import { createGalleryUploader } from "../../resources/js/admin/gallery-upload.js";

globalThis.window = { location: { href: "http://localhost/admin/basecamps/1/gallery", origin: "http://localhost" } };
globalThis.document = { querySelector: () => ({ content: "csrf-token" }), getElementById: () => ({ textContent: '{"messages":{"forbidden":"Forbidden"}}' }) };
const messages = { saved: "Saved", upload_failed: "Upload failed", refresh_failed: "Refresh only", invalid: "Invalid", limit: "Limit", duplicate: "Duplicate" };
const settings = { count: 0, url: "/admin/basecamps/1/photos", refreshUrl: "/admin/basecamps/1/gallery", messages };
const fragment = count => `<section data-gallery-count="${count}"><article>Gallery</article></section>`;
class FakeDropzone {
  static ADDED = "added";
  static instance;
  constructor(element, options) { this.options = options; this.files = []; this.events = {}; this.requests = 0; FakeDropzone.instance = this; }
  on(event, fn) { this.events[event] = fn; }
  emit(event, ...args) { return this.events[event]?.(...args); }
  getAcceptedFiles() { return this.files.filter(file => file.accepted === true); }
  getRejectedFiles() { return this.files.filter(file => file.accepted === false); }
  enqueueFile(file) { file.status = "queued"; }
  processQueue() { this.requests++; }
  removeAllFiles() { this.files = []; this.emit("removedfile"); }
  removeFile(file) { this.files = this.files.filter(value => value !== file); this.emit("removedfile"); }
  destroy() { this.destroyed = true; }
}
function component(overrides = {}, dependencies = {}) {
  const value = createGalleryUploader({ ...settings, ...overrides }, { loadDropzone: async () => ({ Dropzone: FakeDropzone }), request: async () => fragment(1), ...dependencies });
  value.$nextTick = async () => {};
  value.$refs = { form: {}, dropzone: {}, choose: {}, previews: { querySelectorAll: () => [] }, previewTemplate: { innerHTML: "<article></article>" }, photos: { innerHTML: "Original gallery" } };
  return value;
}
function file(name = "a.jpg", accepted = true) { return { name, size: 100, lastModified: 1, accepted, status: "added" }; }

test("queued photos use one explicit multipart upload with session/CSRF and prevent double submit", async () => {
  const state = component(); await state.init();
  const dz = FakeDropzone.instance;
  assert.equal(dz.options.paramName, "photos");
  assert.equal(dz.options.uploadMultiple, true);
  assert.equal(dz.options.autoProcessQueue, false);
  assert.equal(dz.options.parallelUploads, 3);
  assert.equal(dz.options.withCredentials, true);
  assert.equal(dz.options.headers["X-CSRF-TOKEN"], "csrf-token");
  assert.equal(dz.requests, 0);
  dz.files = [file(), file("b.jpg")]; state.sync();
  state.upload(); state.upload();
  assert.equal(dz.requests, 1);
  assert.equal(state.busy, true);
  dz.emit("totaluploadprogress", 57); assert.equal(state.progress, 57);
  await dz.emit("successmultiple", dz.files, { success: true, data: { photo_count: 2 } });
  assert.equal(state.busy, false);
  assert.equal(dz.files.length, 0);
  assert.equal(state.status, "Saved");
  assert.match(state.$refs.photos.innerHTML, /data-gallery-count/);
});

test("validation failures keep files for correction/retry without displaying raw HTML", async () => {
  const state = component(); await state.init(); const dz = FakeDropzone.instance;
  const photo = file(); dz.files = [photo]; state.sync(); state.upload();
  photo.status = "error";
  dz.options.error(photo, { errors: { "photos.0": ["Invalid dimensions"] } }, { status: 422 });
  dz.emit("errormultiple");
  assert.equal(state.error, "Invalid dimensions");
  assert.equal(state.busy, false); assert.equal(dz.files.length, 1);
  state.upload(); assert.equal(dz.requests, 2);
  dz.options.error(photo, "<html>Private debug trace</html>", { status: 500 });
  dz.emit("errormultiple");
  assert.equal(state.error, "Upload failed");
  dz.files.push(file("bad.svg", false)); state.sync(); state.upload();
  assert.equal(dz.requests, 2);
});

test("committed uploads are not resent when gallery refresh fails", async () => {
  let refreshes = 0;
  const state = component({}, { request: async () => { if (++refreshes === 1) throw new Error("offline"); return fragment(3); } });
  await state.init(); const dz = FakeDropzone.instance;
  dz.files = [file()]; state.sync(); state.upload();
  await dz.emit("successmultiple", dz.files, { success: true, data: { photo_count: 3 } });
  assert.equal(dz.files.length, 0); assert.equal(state.needsRefresh, true);
  assert.equal(state.error, "Refresh only");
  state.upload(); assert.equal(dz.requests, 1);
  await state.refresh();
  assert.equal(state.needsRefresh, false); assert.equal(state.count, 3);
  assert.equal(dz.requests, 1);
});

test("duplicate selections and full galleries do not upload and bad fragments preserve the current list", async () => {
  const state = component({ count: 19 }, { request: async () => "<html>Login</html>" });
  await state.init(); const dz = FakeDropzone.instance;
  assert.equal(dz.options.maxFiles, 1);
  const first = file(), duplicate = file(); dz.files = [first, duplicate];
  dz.emit("addedfile", duplicate);
  assert.equal(dz.files.length, 1); assert.equal(state.error, "Duplicate");
  state.count = 20; state.sync(); state.upload();
  assert.equal(dz.options.maxFiles, 0); assert.equal(dz.requests, 0);
  await state.refresh();
  assert.equal(state.$refs.photos.innerHTML, "Original gallery");
  assert.equal(state.needsRefresh, true);
});

test("cross-origin targets and late imports after teardown cannot initialize an uploader", async () => {
  let loads = 0;
  const unsafe = component({ url: "https://evil.example/upload" }, { loadDropzone: async () => { loads++; return { Dropzone: FakeDropzone }; } });
  await unsafe.init(); assert.equal(loads, 0); assert.equal(unsafe.ready, false);
  let resolve;
  const state = component({}, { loadDropzone: () => new Promise(done => { resolve = done; }) });
  const pending = state.init(); await Promise.resolve();
  state.destroy(); resolve({ Dropzone: FakeDropzone }); await pending;
  assert.equal(state.ready, false);
});
