import { message } from "./config.js";
import { notify } from "./toast.js";

export class AjaxError extends Error {
  constructor(status, payload = {}) {
    const key =
      {
        401: "unauthenticated",
        403: "forbidden",
        404: "not_found",
        419: "expired",
        422: "validation",
        429: "rate_limited",
      }[status] || "server_error";
    super(payload.message || message(key));
    this.status = status;
    this.errors = payload.errors || {};
  }
}

export async function request(url, options = {}) {
  const target = new URL(url, window.location.href);
  if (target.origin !== window.location.origin) throw new AjaxError(403);
  const { html = false, ...settings } = options;
  let response;
  try {
    response = await fetch(target.href, {
      credentials: "same-origin",
      redirect: "error",
      ...settings,
      headers: {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
        "X-CSRF-TOKEN":
          document.querySelector('meta[name="csrf-token"]')?.content || "",
        ...settings.headers,
      },
    });
  } catch (error) {
    if (error.name === "AbortError") throw error;
    throw new AjaxError(0);
  }
  const json = response.headers
    .get("content-type")
    ?.includes("application/json");
  let payload;
  try {
    payload = json
      ? await response.json()
      : html && response.ok
        ? await response.text()
        : null;
  } catch {
    throw new AjaxError(response.status);
  }
  if (!response.ok) throw new AjaxError(response.status, payload || {});
  if (html ? typeof payload !== "string" : payload === null)
    throw new AjaxError(0);
  return payload;
}

export function clearErrors(form) {
  form
    .querySelectorAll("[data-validation-summary], .ajax-field-error")
    .forEach((node) => node.remove());
  form.querySelectorAll('[id$="-error"]').forEach((node) => {
    node.textContent = "";
  });
  form
    .querySelectorAll("[aria-invalid]")
    .forEach((node) => node.setAttribute("aria-invalid", "false"));
}

export function showErrors(form, errors) {
  const summary = document.createElement("div");
  summary.dataset.validationSummary = "";
  summary.className =
    "rounded-xl border border-danger/30 bg-danger/5 p-4 text-sm text-danger";
  summary.setAttribute("role", "alert");
  summary.tabIndex = -1;
  for (const [name, entries] of Object.entries(errors)) {
    const base = name.split(".")[0];
    const bracket = name.replace(/\.([^.]+)/g, "[$1]");
    const controls = [...form.elements].filter(
      (field) =>
        !field.disabled &&
        [name, bracket, `${name}[]`, base, `${base}[]`].includes(field.name),
    );
    const text = document.createElement("p");
    text.textContent = entries.join(" ");
    summary.append(text);
    const targetId = `${base}-error`;
    let feedback = [...form.querySelectorAll("[id]")].find(
      (node) => node.id === targetId,
    );
    if (!feedback && controls[0]) {
      feedback = document.createElement("p");
      feedback.id = targetId;
      feedback.className = "ajax-field-error mt-2 text-xs text-danger";
      controls[0].parentElement.append(feedback);
    }
    if (feedback) feedback.textContent = entries.join(" ");
    controls.forEach((field) => {
      field.setAttribute("aria-invalid", "true");
      field.setAttribute(
        "aria-describedby",
        `${field.getAttribute("aria-describedby") || ""} ${targetId}`.trim(),
      );
      const widget =
        field.nextElementSibling?.querySelector(".select2-selection");
      widget?.setAttribute("aria-invalid", "true");
      widget?.setAttribute("aria-describedby", targetId);
    });
  }
  form.prepend(summary);
  summary.focus();
}

const pending = new WeakSet();
export async function submitForm(form) {
  if (pending.has(form)) return null;
  pending.add(form);
  const buttons = [
    ...form.querySelectorAll(
      'button[type="submit"], button:not([type]), [data-submit-button]',
    ),
  ];
  const before = buttons.map((button) => ({
    button,
    disabled: button.disabled,
    html: button.innerHTML,
  }));
  // Capture successful controls before disabling submission buttons.
  const body = new FormData(form);
  clearErrors(form);
  form.setAttribute("aria-busy", "true");
  buttons.forEach((button) => {
    button.disabled = true;
    button.textContent = message("loading");
  });
  window.dispatchEvent(
    new CustomEvent("admin-submit-state", { detail: { form, busy: true } }),
  );
  try {
    // Laravel method spoofing preserves multipart parsing for PUT/PATCH/DELETE forms.
    const method = body.has("_method")
      ? "POST"
      : (form.method || "POST").toUpperCase();
    const payload = await request(form.action, { method, body });
    if (payload.success !== true) throw new AjaxError(0);
    notify(payload.message);
    if (form.hasAttribute("data-reset-on-success")) {
      form.reset();
      form.dispatchEvent(
        new CustomEvent("admin-form-reset", { bubbles: true }),
      );
    }
    window.dispatchEvent(
      new CustomEvent("admin-saved", {
        detail: { form, payload, resources: form.dataset.refresh || "" },
      }),
    );
    return payload;
  } catch (error) {
    if (error.status === 422 && Object.keys(error.errors).length)
      showErrors(form, error.errors);
    notify(error.message || message("server_error"), "error", {
      persistent: true,
    });
    return null;
  } finally {
    before.forEach(({ button, disabled, html }) => {
      button.disabled = disabled;
      button.innerHTML = html;
    });
    pending.delete(form);
    form.removeAttribute("aria-busy");
    window.dispatchEvent(
      new CustomEvent("admin-submit-state", { detail: { form, busy: false } }),
    );
  }
}

export function registerForms(root = document) {
  root.querySelectorAll("[data-admin-form]").forEach((form) => {
    form.noValidate = true;
  });
}
export function bindFormSubmission() {
  document.addEventListener("submit", (event) => {
    if (!event.target.matches("[data-admin-form]")) return;
    event.preventDefault();
    submitForm(event.target);
  });
}
