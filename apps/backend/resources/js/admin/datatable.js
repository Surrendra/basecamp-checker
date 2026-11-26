import DataTable from "datatables.net-dt";
import { refreshTable } from "./table-state.js";
import { request } from "./ajax.js";
import { message } from "./config.js";
import { notify } from "./toast.js";

const tables = new Map();
const configurations = {
  reservations: [["code",true],["trail",false],["type",true],["starts_at",true],["participants_count",true],["status",true],["actions",false]],
  trails: [["code",true],["name",true],["basecamp_id",false],["distance_km",true],["status",true],["actions",false]],
  trail_quotas: [["hiking_trail_id",false],["quota_date",true],["capacity",true],["actions",false]],
  trail_closures: [["hiking_trail_id",false],["starts_at",true],["ends_at",true],["reason",false],["created_by",false],["actions",false]],
  mountains: [
    ["code", true],
    ["name", true],
    ["elevation_meters", true],
    ["status", true],
    ["actions", false],
  ],
  basecamps: [
    ["code", true],
    ["name", true],
    ["mountain", false],
    ["subdomain", true],
    ["status", true],
    ["actions", false],
  ],
  users: [
    ["name", true],
    ["email", true],
    ["roles", false],
    ["scope", false],
    ["status", true],
    ["actions", false],
  ],
  roles: [
    ["name", true],
    ["label", true],
    ["type", false],
    ["count", true],
    ["status", true],
    ["actions", false],
  ],
  permissions: [
    ["name", true],
    ["module", true],
    ["description", true],
  ],
  "mountain-assignments": [
    ["name", false],
    ["roles", false],
    ["resource", false],
    ["assigned_at", true],
    ["status", true],
    ["actions", false],
  ],
  "basecamp-assignments": [
    ["name", false],
    ["roles", false],
    ["resource", false],
    ["assigned_at", true],
    ["status", true],
    ["actions", false],
  ],
};
function filterForm(resource) {
  return [...document.querySelectorAll("[data-table-filters]")].find((form) =>
    form.dataset.tableFilters.split(",").includes(resource),
  );
}
function matrixRoles() {
  return [
    ...(document.querySelector("[data-matrix-picker]")?.selectedOptions || []),
  ].map((option) => ({ id: option.value, text: option.textContent }));
}
function initialize(table) {
  const resource = table.dataset.adminTable;
  if (tables.has(resource)) return;
  const customFilters = filterForm(resource);
  const definition =
    resource === "role-matrix"
      ? [
          ["name", true],
          ...matrixRoles().map((role) => [`role_${role.id}`, false]),
        ]
      : configurations[resource];
  let current;
  const instance = new DataTable(table, {
    serverSide: true,
    processing: true,
    pageLength: 20,
    lengthMenu: [10, 20, 25, 50, 100],
    order: resource.endsWith("-assignments") ? [[3, "desc"]] : resource.startsWith("trail_") ? [[1, "asc"]] : [[0, "asc"]],
    layout: {
      topStart: "pageLength",
      topEnd: customFilters?.elements.namedItem("search") ? null : "search",
      bottomStart: "info",
      bottomEnd: "paging",
    },
    language: {
      processing: message("loading"),
      loadingRecords: message("loading"),
      search: message("search"),
      searchPlaceholder: message("search_placeholder"),
      lengthMenu: message("length_menu"),
      info: message("info"),
      infoEmpty: message("info_empty"),
      infoFiltered: message("info_filtered"),
      emptyTable: message("empty"),
      zeroRecords: message("zero"),
      paginate: {
        first: message("first"),
        last: message("last"),
        previous: message("previous"),
        next: message("next"),
      },
      aria: {
        orderable: message("sort_ascending"),
        orderableReverse: message("sort_descending"),
        orderableRemove: message("sort_remove"),
      },
    },
    columns: definition.map(([data, orderable]) => ({
      data,
      orderable,
      render:
        data === "actions"
          ? undefined
          : data === "status"
            ? (value, type, row) => {
                if (type !== "display") return value;
                const label = DataTable.render.text().display(value);
                return `<span class="badge ${row.active ? "status-active" : "status-inactive"}">${label}</span>`;
              }
            : DataTable.render.text(),
      defaultContent: "",
    })),
    ajax(data, callback) {
      current?.abort();
      current = new AbortController();
      const url = new URL(table.dataset.url, location.origin);
      url.searchParams.set("draw", data.draw);
      url.searchParams.set("start", data.start);
      url.searchParams.set("length", data.length);
      url.searchParams.set(
        "search[value]",
        customFilters?.elements.namedItem("search")?.value ?? data.search.value,
      );
      data.order.forEach((order, index) => {
        url.searchParams.set(`order[${index}][column]`, order.column);
        url.searchParams.set(`order[${index}][dir]`, order.dir);
      });
      if (customFilters)
        new FormData(customFilters).forEach((value, key) => {
          if (key !== "search") url.searchParams.set(`filters[${key}]`, value);
        });
      if (resource === "role-matrix")
        matrixRoles().forEach((role) =>
          url.searchParams.append("filters[role_ids][]", role.id),
        );
      table.setAttribute("aria-busy", "true");
      request(url.href, { signal: current.signal })
        .then(callback)
        .catch((error) => {
          if (error.name === "AbortError") return;
          notify(error.message, "error", { persistent: true });
          callback({
            draw: data.draw,
            recordsTotal: 0,
            recordsFiltered: 0,
            data: [],
          });
        })
        .finally(() => table.removeAttribute("aria-busy"));
    },
  });
  table
    .closest("section")
    ?.querySelector("[data-table-fallback]")
    ?.setAttribute("hidden", "");
  tables.set(resource, { instance, abort: () => current?.abort() });
}
export function initializeTables(root = document) {
  root.querySelectorAll("[data-admin-table]").forEach(initialize);
}
export function reloadTables(resources) {
  resources
    .split(",")
    .filter(Boolean)
    .forEach((name) => {
      const table = tables.get(name)?.instance;
      if (!table) return;
      refreshTable(table);
    });
}
export function destroyTables(root) {
  root.querySelectorAll("[data-admin-table]").forEach((table) => {
    const record = tables.get(table.dataset.adminTable);
    record?.abort();
    record?.instance.destroy();
    tables.delete(table.dataset.adminTable);
  });
}
export function bindTables() {
  window.addEventListener("admin-saved", ({ detail }) =>
    reloadTables(detail.resources),
  );
  document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-refresh-table]");
    if (button) reloadTables(button.dataset.refreshTable);
  });
  document.addEventListener("submit", (event) => {
    const form = event.target.closest("[data-table-filters]");
    if (!form) return;
    event.preventDefault();
    form.dataset.tableFilters
      .split(",")
      .forEach((resource) => tables.get(resource)?.instance.order([]).draw());
  });
  let debounce;
  document.addEventListener("input", (event) => {
    const form = event.target.closest("[data-table-filters]");
    if (!form || event.target.name !== "search") return;
    clearTimeout(debounce);
    debounce = setTimeout(() => form.requestSubmit(), 350);
  });
  document.addEventListener("admin-select-change", (event) => {
    if (!event.target.matches("[data-matrix-picker]")) return;
    const table = document.querySelector('[data-admin-table="role-matrix"]');
    destroyTables(table.parentElement);
    table.replaceChildren(
      document.createElement("thead"),
      document.createElement("tbody"),
    );
    const row = table.tHead.insertRow();
    const permission = document.createElement("th");
    permission.textContent =
      document.querySelector('label[for="matrix-roles"]')?.textContent || "";
    row.append(permission);
    matrixRoles().forEach((role) => {
      const header = document.createElement("th");
      header.textContent = role.text;
      row.append(header);
    });
    initialize(table);
  });
}
