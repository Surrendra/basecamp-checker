import $ from "jquery";
import select2 from "select2";
import { request } from "./ajax.js";
import { message } from "./config.js";
import { notify } from "./toast.js";
import { dropdownParent } from "./select2-position.js";

select2(window, $);
const controllers = new WeakMap();

export function initializeSelects(root = document) {
  root.querySelectorAll("select[data-admin-select]").forEach((select) => {
    if ($(select).hasClass("select2-hidden-accessible")) return;
    const settings = {
      width: "100%",
      dropdownParent: $(dropdownParent(select, document.body)),
      placeholder: message("select_placeholder"),
      allowClear: !select.required,
      maximumSelectionLength: Number(select.dataset.maxSelections) || 0,
      language: {
        noResults: () => message("no_results"),
        searching: () => message("searching"),
        errorLoading: () => message("server_error"),
        loadingMore: () => message("load_more"),
        inputTooShort: () => message("input_short"),
        inputTooLong: () => message("input_long"),
        maximumSelected: () => message("maximum_selected"),
        removeAllItems: () => message("clear"),
        removeItem: () => message("remove"),
        search: () => message("search"),
      },
    };
    if (select.dataset.optionsUrl) {
      settings.ajax = {
        delay: 300,
        transport(params, success, failure) {
          controllers.get(select)?.abort();
          const controller = new AbortController();
          controllers.set(select, controller);
          const url = new URL(select.dataset.optionsUrl, location.origin);
          url.searchParams.set("q", params.data.term || "");
          url.searchParams.set("page", params.data.page || 1);
          request(url.href, { signal: controller.signal })
            .then(success)
            .catch((error) => {
              if (error.name === "AbortError") return;
              failure(error);
              notify(error.message, "error", { persistent: true });
            });
          return { abort: () => controller.abort() };
        },
      };
    }
    $(select).select2(settings);
    $(select).on("change.admin", () => {
      // Select2 updates the native selected options; dispatch a native event for Alpine and matrix controls.
      select.dispatchEvent(new Event("input", { bubbles: true }));
      select.dispatchEvent(
        new CustomEvent("admin-select-change", { bubbles: true }),
      );
    });
  });
}
export function resetSelects(form) {
  form.querySelectorAll("select[data-admin-select]").forEach((select) => {
    $(select).trigger("change.select2");
    select.dispatchEvent(new Event("input", { bubbles: true }));
  });
}
export function destroySelects(root) {
  root.querySelectorAll("select[data-admin-select]").forEach((select) => {
    controllers.get(select)?.abort();
    controllers.delete(select);
    if ($(select).hasClass("select2-hidden-accessible"))
      $(select).off(".admin").select2("destroy");
  });
}
