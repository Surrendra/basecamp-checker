export function actionTrigger(element) {
  const menu = element.closest("[data-action-menu]");
  return menu
    ? document.getElementById(menu.dataset.triggerId) || element
    : element;
}

function positionMenu(menu) {
  const trigger = document.getElementById(menu.dataset.triggerId);
  if (!trigger?.isConnected) return;
  const anchor = trigger.getBoundingClientRect();
  const size = menu.getBoundingClientRect();
  const margin = 8;
  const left = Math.max(
    margin,
    Math.min(
      anchor.right - size.width,
      window.innerWidth - size.width - margin,
    ),
  );
  const below = anchor.bottom + margin;
  const top =
    below + size.height <= window.innerHeight - margin
      ? below
      : Math.max(margin, anchor.top - size.height - margin);
  menu.style.left = `${left}px`;
  menu.style.top = `${top}px`;
}

export function bindActionDropdowns() {
  document.addEventListener(
    "toggle",
    (event) => {
      const menu = event.target;
      if (!menu.matches?.("[data-action-menu]")) return;
      const open = event.newState === "open";
      document
        .getElementById(menu.dataset.triggerId)
        ?.setAttribute("aria-expanded", String(open));
      if (open) positionMenu(menu);
    },
    true,
  );
  document.addEventListener(
    "click",
    (event) => {
      const menu = event.target.closest("[data-action-menu]");
      if (menu && event.target.closest("a, button")) menu.hidePopover();
    },
    true,
  );
  document.addEventListener("keydown", (event) => {
    const trigger = event.target.closest("[popovertarget]");
    if (trigger && event.key === "ArrowDown") {
      const menu = document.getElementById(
        trigger.getAttribute("popovertarget"),
      );
      if (!menu?.matches("[data-action-menu]")) return;
      event.preventDefault();
      menu.showPopover();
      positionMenu(menu);
      menu.querySelector("a, button")?.focus();
    }
  });
  // Closing avoids detached popovers or stale positions after paging and scrolling.
  const close = () =>
    document
      .querySelectorAll("[data-action-menu]:popover-open")
      .forEach((menu) => menu.hidePopover());
  window.addEventListener("resize", close);
  document.addEventListener("scroll", close, true);
}
