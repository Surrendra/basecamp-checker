import { initializeSelects, destroySelects } from './select2.js';

export function registerWalkInForm(Alpine) {
  Alpine.data('walkInForm', () => ({
    // Trails belong to one basecamp, so the trail picker restarts whenever the basecamp changes.
    changeCamp(value) {
      destroySelects(this.$refs.trailWrap);
      const select = this.$refs.trailSelect;
      select.replaceChildren(new Option('', ''));
      const url = new URL(select.dataset.optionsUrl, location.origin);
      if (value) url.searchParams.set('basecamp_id', value); else url.searchParams.delete('basecamp_id');
      select.dataset.optionsUrl = url.href;
      this.$nextTick(() => initializeSelects(this.$refs.trailWrap));
    },
  }));
  // After a walk-in is saved, open its detail page so staff can hand the code to the guest.
  window.addEventListener('admin-saved', ({ detail }) => {
    if (detail.resources !== 'walk-in' || !detail.payload.data?.url) return;
    const target = new URL(detail.payload.data.url, location.origin);
    if (target.origin === location.origin) location.assign(target.href);
  });
}
