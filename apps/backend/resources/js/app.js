// Images referenced from Blade via Vite::asset() must be part of the build, so they are
// served under /build like the CSS and JS.
import.meta.glob(["../images/**"], { eager: true, query: "?url", import: "default" });
import Alpine from "alpinejs";
import { registerAdmin } from "./admin/interactions.js";
import { registerToasts } from "./admin/toast.js";
import { registerModals, bindModalLinks } from "./admin/modal.js";
import { registerForms, bindFormSubmission } from "./admin/ajax.js";
import {
  initializeTables,
  bindTables,
  destroyTables,
} from "./admin/datatable.js";
import {
  initializeSelects,
  resetSelects,
  destroySelects,
} from "./admin/select2.js";

import { bindActionDropdowns } from "./admin/actions-dropdown.js";

import { createGpxExplorer } from "./admin/gpx-explorer.js";
import { createGalleryUploader } from "./admin/gallery-upload.js";

Alpine.data("gpxExplorer", createGpxExplorer);
Alpine.data("galleryUpload", createGalleryUploader);
import { registerReservationForm } from "./admin/reservation-form.js";
import { registerWalkInForm } from "./admin/walk-in-form.js";

registerReservationForm(Alpine);
registerWalkInForm(Alpine);
registerAdmin(Alpine);
registerToasts(Alpine);
registerModals(Alpine);
window.Alpine = Alpine;
Alpine.start();

if (document.getElementById("admin-ui-config")) {
  registerForms();
  bindFormSubmission();
  bindModalLinks();
  bindActionDropdowns();
  bindTables();
  initializeSelects();
  initializeTables();
  document.addEventListener("admin-form-reset", (event) =>
    resetSelects(event.target),
  );
  window.addEventListener("pageshow", (event) => {
    if (event.persisted) {
      registerForms();
      initializeSelects();
      initializeTables();
    }
  });
  window.addEventListener("pagehide", () => {
    destroySelects(document);
    destroyTables(document);
  });
}
