import test from "node:test";
import assert from "node:assert/strict";
import {
  AjaxError,
  request,
  submitForm,
  showErrors,
} from "../../resources/js/admin/ajax.js";
import { refreshTable } from "../../resources/js/admin/table-state.js";
import { createModalState } from "../../resources/js/admin/modal-state.js";
import { registerToasts } from "../../resources/js/admin/toast.js";

const messages = {
  loading: "Loading",
  server_error: "Server unavailable",
  unauthenticated: "Sign in again",
  forbidden: "Access denied",
  expired: "Refresh session",
  validation: "Review fields",
  rate_limited: "Wait",
  not_found: "Not found",
};
const events = [];
globalThis.window = {
  location: {
    href: "http://localhost/admin/users",
    origin: "http://localhost",
  },
  dispatchEvent: (event) => events.push(event),
  addEventListener() {},
  removeEventListener() {},
};
globalThis.CustomEvent = class {
  constructor(type, options) {
    this.type = type;
    this.detail = options.detail;
  }
};
globalThis.document = {
  getElementById: () => ({ textContent: JSON.stringify({ messages }) }),
  querySelector: () => ({ content: "test-csrf" }),
};

function response(body, status = 200) {
  return new Response(JSON.stringify(body), {
    status,
    headers: { "Content-Type": "application/json" },
  });
}
function formStub() {
  return {
    method: "POST",
    action: "/admin/users",
    dataset: { refresh: "users" },
    elements: [],
    querySelectorAll: () => [],
    setAttribute() {},
    removeAttribute() {},
    hasAttribute: () => false,
  };
}

test("AJAX keeps CSRF/session credentials and rejects cross-origin destinations", async () => {
  let sent;
  globalThis.fetch = async (url, options) => {
    sent = { url, options };
    return response({ success: true });
  };
  await request("/admin/users", { method: "POST", body: "{}" });
  assert.equal(sent.options.credentials, "same-origin");
  assert.equal(sent.options.redirect, "error");
  assert.equal(sent.options.headers["X-CSRF-TOKEN"], "test-csrf");
  assert.equal(sent.options.headers.Accept, "application/json");
  await assert.rejects(
    request("https://evil.example"),
    (error) => error.status === 403,
  );
});

test("HTTP status and non-JSON error handling never expose an HTML debug page", async () => {
  for (const status of [401, 403, 419, 422, 429, 500]) {
    globalThis.fetch = async () =>
      response(
        {
          message: `safe-${status}`,
          errors: status === 422 ? { name: ["Required"] } : {},
        },
        status,
      );
    await assert.rejects(
      request("/admin/users"),
      (error) =>
        error instanceof AjaxError &&
        error.status === status &&
        error.message === `safe-${status}`,
    );
  }
  globalThis.fetch = async () =>
    new Response("<private-stack>", { status: 500 });
  await assert.rejects(
    request("/admin/users"),
    (error) => error.message === messages.server_error,
  );
  globalThis.fetch = async () => {
    throw new TypeError("private transport detail");
  };
  await assert.rejects(
    request("/admin/users"),
    (error) => error.message === messages.server_error,
  );
});

test("a pending write is submitted once and refreshes the table only after success", async () => {
  const original = globalThis.FormData;
  globalThis.FormData = class {
    has() {
      return false;
    }
  };
  let release;
  let calls = 0;
  globalThis.fetch = () => {
    calls++;
    return new Promise((resolve) => {
      release = resolve;
    });
  };
  const form = formStub();
  events.length = 0;
  const first = submitForm(form);
  assert.equal(await submitForm(form), null);
  assert.equal(calls, 1);
  assert.equal(
    events.some((event) => event.type === "admin-saved"),
    false,
  );
  release(response({ success: true, message: "Saved", data: { id: 1 } }));
  assert.equal((await first).data.id, 1);
  assert.equal(
    events.filter((event) => event.type === "admin-saved").length,
    1,
  );
  assert.equal(
    events.find((event) => event.type === "admin-saved").detail.resources,
    "users",
  );
  globalThis.FormData = original;
});

test("failed writes retain the form and release the double-submission lock", async () => {
  const original = globalThis.FormData;
  globalThis.FormData = class {
    has() {
      return true;
    }
  };
  let calls = 0;
  const form = formStub();
  form.reset = () => assert.fail("A failed form must not reset");
  globalThis.fetch = async (_url, options) => {
    calls++;
    assert.equal(options.method, "POST");
    return response({ message: "Denied" }, 403);
  };
  events.length = 0;
  assert.equal(await submitForm(form), null);
  assert.equal(await submitForm(form), null);
  assert.equal(calls, 2);
  assert.equal(
    events.some((event) => event.type === "admin-saved"),
    false,
  );
  globalThis.FormData = original;
});

test("inline validation renders text and associates array errors with their select", () => {
  function node() {
    return {
      dataset: {},
      children: [],
      setAttribute(key, value) {
        this[key] = value;
      },
      append(child) {
        this.children.push(child);
      },
      focus() {
        this.focused = true;
      },
    };
  }
  const original = document.createElement;
  document.createElement = node;
  const feedback = node();
  feedback.id = "roles-error";
  const field = {
    name: "roles[]",
    disabled: false,
    setAttribute(key, value) {
      this[key] = value;
    },
    getAttribute: () => "",
    nextElementSibling: null,
  };
  const form = {
    elements: [field],
    querySelectorAll: () => [feedback],
    prepend(summary) {
      this.summary = summary;
    },
  };
  showErrors(form, { "roles.0": ["<script>unsafe</script>"] });
  assert.equal(feedback.textContent, "<script>unsafe</script>");
  assert.equal(feedback.innerHTML, undefined);
  assert.equal(field["aria-invalid"], "true");
  assert.equal(field["aria-describedby"], "roles-error");
  assert.equal(form.summary.focused, true);
  document.createElement = original;
});

test("nested participant validation identifies bracket-named form controls", () => {
  const original = document.createElement;
  document.createElement = () => ({ dataset: {}, children: [], setAttribute(key, value) { this[key] = value; }, append(child) { this.children.push(child); }, focus() {} });
  try {
    const feedback = { id: "participants-error" };
    const field = { name: "participants[1][full_name]", disabled: false, setAttribute(key, value) { this[key] = value; }, getAttribute: () => "", nextElementSibling: null };
    const form = { elements: [field], querySelectorAll: () => [feedback], prepend() {} };
    showErrors(form, { "participants.1.full_name": ["Name is required"] });
    assert.equal(field["aria-invalid"], "true");
    assert.equal(field["aria-describedby"], "participants-error");
    assert.equal(feedback.textContent, "Name is required");
  } finally { document.createElement = original; }
});

test("table refresh preserves pagination and corrects an empty final page", () => {
  let reset;
  let moved;
  const page = (value) => {
    moved = value;
    return { draw: () => {} };
  };
  page.info = () => ({ page: 2, start: 40, recordsDisplay: 40 });
  refreshTable({
    page,
    ajax: {
      reload: (callback, value) => {
        reset = value;
        callback();
      },
    },
  });
  assert.equal(reset, false);
  assert.equal(moved, "last");
});

test("modal requests show loading, retain errors, clean widgets, and restore focus", async () => {
  let resolve;
  let cleaned = false;
  let focused = false;
  const dialog = {
    open: false,
    showModal() {
      this.open = true;
    },
    close() {
      this.open = false;
    },
  };
  const content = { children: [], contains: () => false, replaceChildren() {} };
  const Alpine = { mutateDom: (fn) => fn(), destroyTree() {} };
  const state = createModalState({
    Alpine,
    request: () =>
      new Promise((yes) => {
        resolve = yes;
      }),
    registerForms() {},
    initializeSelects() {},
    destroySelects: () => {
      cleaned = true;
    },
    config: () => ({}),
    message: () => "Failed",
  });
  state.$refs = { dialog, content };
  state.$nextTick = (fn) => fn();
  state.returnFocus = {
    isConnected: true,
    focus: () => {
      focused = true;
    },
  };
  const trigger = state.returnFocus;
  const loading = state.openForm("/admin/users/create", trigger);
  assert.equal(state.busy, true);
  assert.equal(dialog.open, true);
  state.submitting = true;
  state.close();
  assert.equal(dialog.open, true);
  state.submitting = false;
  state.close();
  assert.equal(dialog.open, false);
  state.afterClose();
  assert.equal(cleaned, true);
  assert.equal(focused, true);
  // Resolve after cancellation: an aborted native fetch rejects instead in production.
  resolve(null);
  await loading;
});

test("toasts deduplicate the same action and allow manual dismissal", () => {
  let factory;
  const original = window.addEventListener;
  let listener;
  window.addEventListener = (_type, fn) => {
    listener = fn;
  };
  registerToasts({
    data: (_name, fn) => {
      factory = fn;
    },
  });
  const state = factory();
  state.init();
  listener({ detail: { type: "error", message: "Denied", persistent: true } });
  listener({ detail: { type: "error", message: "Denied", persistent: true } });
  assert.equal(state.notices.length, 1);
  state.dismiss(state.notices[0].id);
  assert.equal(state.notices.length, 0);
  state.destroy();
  window.addEventListener = original;
});

test("closing and reopening a modal preserves its content ref and reinitializes Select2", async () => {
  const child = { id: "form" };
  const content = {
    children: [child],
    contains: () => false,
    querySelector: () => ({ focus() {} }),
    replaceChildren() {
      this.children = [];
      this.innerHTML = "";
    },
  };
  const dialog = {
    open: true,
    showModal() {
      this.open = true;
    },
    close() {
      this.open = false;
    },
  };
  let state;
  const destroyed = [];
  let initialized = 0;
  const Alpine = {
    mutateDom: (callback) => callback(),
    destroyTree(node) {
      destroyed.push(node);
      if (node === content) delete state.$refs.content;
    },
    initTree() {
      content.children = [child];
    },
  };
  state = createModalState({
    Alpine,
    request: async () => "<form><select multiple data-select2></select></form>",
    registerForms() {},
    initializeSelects(root) {
      assert.equal(root, content);
      initialized++;
    },
    destroySelects() {},
    config: () => ({}),
    message: () => "Failed",
  });
  state.$refs = { content, dialog };
  state.$nextTick = async () => {};
  const trigger = { isConnected: true, focus() {} };
  state.returnFocus = trigger;
  state.afterClose();
  assert.equal(state.$refs.content, content);
  assert.deepEqual(destroyed, [child]);
  await state.openForm("/admin/users/create", trigger);
  assert.equal(initialized, 1);
  state.close();
  state.afterClose();
  await state.openForm("/admin/users/1/edit", trigger);
  assert.equal(initialized, 2);
  assert.equal(state.error, "");
});

test("Select2 anchors to its field inside a scrolled dialog, not the dialog scroll box", async () => {
  const { dropdownParent } =
    await import("../../resources/js/admin/select2-position.js");
  const classes = new Set();
  const field = { classList: { add: (value) => classes.add(value) } };
  const modal = { scrollTop: 500 };
  const select = { parentElement: field, closest: () => modal };
  const body = {};
  assert.equal(dropdownParent(select, body), field);
  assert.equal(classes.has("relative"), true);
  modal.scrollTop = 800;
  assert.equal(dropdownParent(select, body), field);
  assert.notEqual(dropdownParent(select, body), modal);
  assert.equal(dropdownParent({ closest: () => null }, body), body);
});

test("master status confirmations submit the explicit state and refresh only the target table", () => {
  const original = document.createElement;
  document.createElement = () => ({
    dataset: {}, children: [],
    append(...children) { this.children.push(...children); },
    addEventListener() {},
    focus() { this.focused = true; },
  });
  try {
    const content = { replaceChildren(child) { this.child = child; } };
    const state = createModalState({
      registerForms() {},
      config: () => ({ cancel: "Cancel", confirm: "Confirm", confirmDescription: "Access change" }),
    });
    state.$refs = { content, dialog: { showModal() {} } };
    state.openConfirmation({ url: "/admin/basecamps/12/status", label: "Deactivate", method: "PATCH", status: "inactive", resources: "basecamps", description: "Master data only" });
    const [title, description, form] = content.child.children;
    assert.equal(title.textContent, "Deactivate");
    assert.equal(description.textContent, "Master data only");
    assert.equal(form.action, "/admin/basecamps/12/status");
    assert.equal(form.dataset.refresh, "basecamps");
    assert.equal(form.children.find((child) => child.name === "_method").value, "PATCH");
    assert.equal(form.children.find((child) => child.name === "status").value, "inactive");
    state.openConfirmation({ url: "/admin/users/12", label: "Deactivate" });
    const legacy = content.child.children[2];
    assert.equal(legacy.children.find((child) => child.name === "_method").value, "DELETE");
    assert.equal(legacy.children.some((child) => child.name === "status"), false);
  } finally {
    document.createElement = original;
  }
});
