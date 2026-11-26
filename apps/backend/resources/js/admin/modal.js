import { actionTrigger } from "./actions-dropdown.js";
import { request, registerForms } from "./ajax.js";
import { initializeSelects, destroySelects } from "./select2.js";
import { config, message } from "./config.js";

import { createModalState } from "./modal-state.js";

export function registerModals(Alpine) {
  Alpine.data("adminModal", () =>
    createModalState({
      Alpine,
      request,
      registerForms,
      initializeSelects,
      destroySelects,
      config,
      message,
    }),
  );
}
export function bindModalLinks() {
  document.addEventListener("click", (event) => {
    const link = event.target.closest("[data-modal-url]");
    if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
      event.preventDefault();
      window.dispatchEvent(
        new CustomEvent("admin-open-modal", {
          detail: { url: link.dataset.modalUrl, trigger: actionTrigger(link) },
        }),
      );
    }
    const confirmation = event.target.closest("[data-confirm-url]");
    if (confirmation) {
      window.dispatchEvent(
        new CustomEvent("admin-confirm", {
          detail: {
            url: confirmation.dataset.confirmUrl,
            label: confirmation.dataset.confirmLabel,
            method: confirmation.dataset.confirmMethod,
            status: confirmation.dataset.confirmStatus,
            resources: confirmation.dataset.confirmRefresh,
            description: confirmation.dataset.confirmDescription,
            trigger: actionTrigger(confirmation),
          },
        }),
      );
    }
    const cancel = event.target.closest("[data-modal-cancel]");
    if (cancel?.closest("dialog")) {
      event.preventDefault();
      cancel
        .closest("dialog")
        .dispatchEvent(new Event("cancel", { cancelable: true }));
    }
  });
}
