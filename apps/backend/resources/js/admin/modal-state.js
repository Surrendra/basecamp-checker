export function createModalState({
  Alpine,
  request,
  registerForms,
  initializeSelects,
  destroySelects,
  config,
  message,
}) {
  return {
    busy: false,
    submitting: false,
    error: "",
    init() {
      this.onSubmit = ({ detail }) => {
        if (this.$refs.content.contains(detail.form))
          this.submitting = detail.busy;
      };
      this.onSaved = ({ detail }) => {
        if (this.$refs.content.contains(detail.form)) this.close(true);
      };
      window.addEventListener("admin-submit-state", this.onSubmit);
      window.addEventListener("admin-saved", this.onSaved);
    },
    async openForm(url, trigger) {
      if (this.submitting || this.busy) return;
      this.returnFocus = trigger || document.activeElement;
      this.error = "";
      this.busy = true;
      this.controller = new AbortController();
      this.$refs.dialog.showModal();
      try {
        const html = await request(url, {
          html: true,
          headers: { "X-Admin-Fragment": "form" },
          signal: this.controller.signal,
        });
        if (this.controller.signal.aborted || !this.$refs.dialog.open) return;
        const content = this.$refs.content;
        Alpine.mutateDom(() => {
          content.innerHTML = html;
          Alpine.initTree(content);
        });
        await this.$nextTick();
        if (this.controller.signal.aborted || !this.$refs.dialog.open) return;
        registerForms(content);
        initializeSelects(content);
        content
          .querySelector('input:not([type="hidden"]), select, button')
          ?.focus();
      } catch (error) {
        if (error.name !== "AbortError")
          this.error = error.message || message("server_error");
      } finally {
        this.busy = false;
      }
    },
    openConfirmation({ url, label, trigger, method: verb = "DELETE", status, resources, description: explanation }) {
      if (this.submitting || this.busy) return;
      this.returnFocus = trigger;
      this.error = "";
      const section = document.createElement("section");
      const title = document.createElement("h2");
      title.className = "text-xl font-semibold";
      title.textContent = label;
      const description = document.createElement("p");
      description.className = "my-4 text-sm text-sage";
      description.textContent = explanation || config().confirmDescription;
      const form = document.createElement("form");
      form.method = "POST";
      form.action = url;
      form.dataset.adminForm = "";
      form.dataset.refresh = resources || "users,mountain-assignments,basecamp-assignments";
      const method = document.createElement("input");
      method.type = "hidden";
      method.name = "_method";
      method.value = verb === "PATCH" ? "PATCH" : "DELETE";
      if (status === "active" || status === "inactive") {
        const state = document.createElement("input");
        state.type = "hidden";
        state.name = "status";
        state.value = status;
        form.append(state);
      }
      const cancel = document.createElement("button");
      cancel.type = "button";
      cancel.className = "secondary mr-3";
      cancel.textContent = config().cancel;
      cancel.addEventListener("click", () => this.close());
      const submit = document.createElement("button");
      submit.type = "submit";
      submit.className = "danger";
      submit.textContent = config().confirm;
      form.append(method, cancel, submit);
      section.append(title, description, form);
      this.$refs.content.replaceChildren(section);
      registerForms(this.$refs.content);
      this.$refs.dialog.showModal();
      cancel.focus();
    },
    close(force = false) {
      if (this.submitting && !force) return;
      this.controller?.abort();
      this.$refs.dialog.close();
    },
    afterClose() {
      // The container owns x-ref="content". Destroying it removes the reference
      // from the modal component and breaks initialization on the next opening.
      const content = this.$refs.content;
      destroySelects(content);
      Alpine.mutateDom(() => {
        [...content.children].forEach((child) => Alpine.destroyTree(child));
        content.replaceChildren();
      });
      this.submitting = false;
      if (this.returnFocus?.isConnected) this.returnFocus.focus();
      else document.querySelector("#main-content")?.focus();
    },
    destroy() {
      this.controller?.abort();
      destroySelects(this.$refs.content);
      window.removeEventListener("admin-submit-state", this.onSubmit);
      window.removeEventListener("admin-saved", this.onSaved);
    },
  };
}
