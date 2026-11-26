export function notify(message, type = "success", options = {}) {
  window.dispatchEvent(
    new CustomEvent("admin-toast", { detail: { message, type, ...options } }),
  );
}
export function registerToasts(Alpine) {
  Alpine.data("adminNotifications", () => ({
    notices: [],
    timers: new Map(),
    init() {
      this.listener = ({ detail }) => {
        if (
          this.notices.some(
            (item) =>
              item.message === detail.message && item.type === detail.type,
          )
        )
          return;
        const toast = { ...detail, id: crypto.randomUUID() };
        this.notices.push(toast);
        if (toast.type !== "error" && !toast.persistent) {
          this.timers.set(
            toast.id,
            setTimeout(() => this.dismiss(toast.id), 6000),
          );
        }
      };
      window.addEventListener("admin-toast", this.listener);
    },
    dismiss(id) {
      clearTimeout(this.timers.get(id));
      this.timers.delete(id);
      this.notices = this.notices.filter((item) => item.id !== id);
    },
    destroy() {
      window.removeEventListener("admin-toast", this.listener);
      this.timers.forEach(clearTimeout);
    },
  }));
}
