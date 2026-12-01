import { request, AjaxError } from "./ajax.js";

export function galleryError(payload, fallback) {
  if (payload && typeof payload === "object") {
    const errors = Object.values(payload.errors || {}).flat().filter(value => typeof value === "string");
    if (errors.length) return errors.join("\n");
    if (typeof payload.message === "string") return payload.message;
  }
  return fallback;
}

export function createGalleryUploader(settings, dependencies = {}) {
  const load = dependencies.loadDropzone || (() => import("dropzone"));
  const fetchHtml = dependencies.request || request;
  let dz;
  let Dropzone;
  let destroyed = false;
  return {
    count: settings.count, messages: settings.messages, ready: false, busy: false,
    refreshing: false, queued: 0, invalid: 0, progress: 0, error: "", status: "", needsRefresh: false,
    async init() {
      if (!this.$refs.form) return;
      try {
        const target = new URL(settings.url, window.location.href);
        const refresh = new URL(settings.refreshUrl, window.location.href);
        if (target.origin !== window.location.origin || refresh.origin !== window.location.origin) throw new AjaxError(403);
        await this.$nextTick();
        const module = await load();
        if (destroyed) return;
        Dropzone = module.Dropzone || module.default;
        const component = this;
        dz = new Dropzone(this.$refs.dropzone, {
          url: target.href, method: "post", paramName: "photos", uploadMultiple: true,
          parallelUploads: 3, maxFiles: Math.min(3, 20 - this.count), maxFilesize: settings.maxFileSizeMb ?? 2,
          acceptedFiles: "image/jpeg,image/png,image/webp", autoProcessQueue: false,
          autoQueue: false, addRemoveLinks: false, timeout: 120000, withCredentials: true,
          clickable: this.$refs.choose, previewsContainer: this.$refs.previews,
          previewTemplate: this.$refs.previewTemplate.innerHTML,
          headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || "" },
          dictInvalidFileType: this.messages.invalid, dictFileTooBig: this.messages.invalid,
          dictMaxFilesExceeded: this.messages.limit, dictResponseError: this.messages.upload_failed,
          error(file, payload, xhr) {
            // Never display a redirected login page or an HTML/debug response.
            const text = xhr ? galleryError(payload, component.messages.upload_failed)
              : typeof payload === "string" ? payload : component.messages.upload_failed;
            file.previewElement?.classList.add("dz-error");
            file.previewElement?.querySelectorAll("[data-dz-errormessage]").forEach(node => { node.textContent = text; });
            component.error = text;
            queueMicrotask(() => component.sync());
          },
        });
        dz.hiddenFileInput?.setAttribute("aria-label", this.messages.choose);
        dz.on("addedfile", file => {
          if (this.busy || this.refreshing) { dz.removeFile(file); return; }
          const duplicate = dz.files.some(other => other !== file && other.name === file.name && other.size === file.size && other.lastModified === file.lastModified);
          if (duplicate) { dz.removeFile(file); this.error = this.messages.duplicate; }
          queueMicrotask(() => this.sync());
        });
        dz.on("maxfilesexceeded", file => { dz.removeFile(file); this.error = this.messages.limit; this.sync(); });
        dz.on("removedfile", () => this.sync());
        dz.on("totaluploadprogress", percent => { this.progress = Math.max(0, Math.min(100, percent)); });
        dz.on("errormultiple", () => { this.busy = false; this.sync(); });
        dz.on("successmultiple", async (_files, payload) => {
          if (!payload || payload.success !== true || !Number.isInteger(payload.data?.photo_count)) {
            this.error = this.messages.upload_failed; this.busy = false; this.sync(); return;
          }
          this.count = payload.data.photo_count;
          // Clear committed files before refreshing: a failed refresh must never resend them.
          dz.removeAllFiles();
          this.error = ""; this.status = this.messages.saved;
          this.needsRefresh = true;
          await this.refresh();
          this.busy = false; this.sync();
        });
        this.ready = true;
      } catch {
        this.error = this.messages.upload_failed;
      }
    },
    sync() {
      if (!dz || destroyed) return;
      this.queued = dz.getAcceptedFiles().length;
      this.invalid = dz.getRejectedFiles().length;
      dz.options.maxFiles = Math.max(0, Math.min(3, 20 - this.count));
      this.$refs.previews.querySelectorAll("[data-dz-remove]").forEach(button => { button.disabled = this.busy || this.refreshing; });
    },
    upload() {
      if (!dz || this.busy || this.refreshing || this.needsRefresh || this.invalid || !this.queued || this.count >= 20) return;
      this.busy = true; this.progress = 0; this.error = ""; this.status = "";
      try {
        for (const file of dz.getAcceptedFiles()) {
          file.status = Dropzone.ADDED;
          file.previewElement?.classList.remove("dz-error", "dz-success");
          file.previewElement?.querySelectorAll("[data-dz-errormessage]").forEach(node => { node.textContent = ""; });
          dz.enqueueFile(file);
        }
        this.sync();
        dz.processQueue();
      } catch {
        this.error = this.messages.upload_failed; this.busy = false; this.sync();
      }
    },
    async refresh() {
      if (this.refreshing || destroyed) return;
      this.refreshing = true; this.sync();
      try {
        const html = await fetchHtml(settings.refreshUrl, { html: true, headers: { Accept: "text/html", "X-Admin-Fragment": "gallery" } });
        if (destroyed) return;
        const match = html.match(/^\s*<section data-gallery-count="(\d+)"/);
        const value = match ? Number(match[1]) : NaN;
        if (!Number.isInteger(value) || value < 0 || value > 20) throw new Error("Invalid gallery fragment");
        this.$refs.photos.innerHTML = html;
        this.count = value;
        this.needsRefresh = false; this.error = "";
      } catch {
        if (!destroyed) { this.needsRefresh = true; this.error = this.messages.refresh_failed; }
      } finally {
        this.refreshing = false; this.sync();
      }
    },
    destroy() { destroyed = true; dz?.destroy(); },
  };
}
