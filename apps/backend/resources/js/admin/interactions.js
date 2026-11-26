export function registerAdmin(Alpine) {
  Alpine.data('adminShell', () => ({
    collapsed: false,
    mobileOpen: false,
    isDesktop: window.matchMedia('(min-width: 1024px)').matches,
    mediaQuery: window.matchMedia('(min-width: 1024px)'),
    init() {
      try { this.collapsed = localStorage.getItem('basecamp.sidebar') === 'collapsed'; } catch {}
      this.onResize = (event) => {
        this.isDesktop = event.matches;
        if (this.isDesktop) this.closeDrawer();
      };
      this.mediaQuery.addEventListener('change', this.onResize);
    },
    destroy() {
      this.mediaQuery.removeEventListener('change', this.onResize);
      document.body.style.overflow = '';
    },
    toggle() {
      if (this.isDesktop) {
        this.collapsed = !this.collapsed;
        try { localStorage.setItem('basecamp.sidebar', this.collapsed ? 'collapsed' : 'expanded'); } catch {}
        return;
      }
      this.mobileOpen ? this.closeDrawer() : this.openDrawer();
    },
    openDrawer() {
      this.mobileOpen = true;
      this.returnFocus = document.activeElement;
      document.body.style.overflow = 'hidden';
      this.$nextTick(() => this.$refs.sidebar.querySelector('a, button')?.focus());
    },
    closeDrawer() {
      if (!this.mobileOpen) return;
      this.mobileOpen = false;
      document.body.style.overflow = '';
      this.returnFocus?.focus();
    },
    trapDrawer(event) {
      if (this.mobileOpen) trapFocus(event, this.$refs.sidebar);
    },
  }));

  Alpine.data('permissionPicker', (selected = []) => ({
    selected: selected.map(String),
    search: '',
    busy: false,
    matches(value) { return value.toLowerCase().includes(this.search.toLowerCase().trim()); },
    selectGroup(ids) { this.selected = [...new Set([...this.selected, ...ids.map(String)])]; },
    clearGroup(ids) { this.selected = this.selected.filter((id) => !ids.map(String).includes(id)); },
  }));

  Alpine.data('confirmation', () => ({
    busy: false,
    open() {
      this.returnFocus = document.activeElement;
      this.$refs.dialog.showModal();
    },
    close() {
      if (!this.busy) this.$refs.dialog.close();
    },
    restoreFocus() { this.returnFocus?.focus(); },
  }));
}

function trapFocus(event, root) {
  if (event.key !== 'Tab') return;
  const items = [...root.querySelectorAll('a, button, input, select, [tabindex="0"]')]
    .filter((item) => !item.disabled && item.getClientRects().length);
  const first = items[0];
  const last = items[items.length - 1];
  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last?.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first?.focus();
  }
}
