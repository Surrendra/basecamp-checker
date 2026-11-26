import $ from 'jquery';
import { initializeSelects, destroySelects } from './select2.js';
import { createParticipantEditor } from './reservation-participants.js';

export function registerReservationForm(Alpine) {
  Alpine.data('reservationForm', () => ({
    ...createParticipantEditor(),
    init() {
      this.$nextTick(() => {
        this.seedParticipants(JSON.parse(this.$refs.seed.textContent));
        this.syncParticipantPicker();
      });
    },
    syncParticipantPicker() {
      destroySelects(this.$refs.participantEditor);
      const picker = this.$refs.participantPicker;
      picker.replaceChildren(new Option('', ''));
      if (this.draft.hiker_id) picker.add(new Option(this.draft.label, this.draft.hiker_id, true, true));
      this.$nextTick(() => initializeSelects(this.$refs.participantEditor));
    },
    selectParticipant(event) {
      const data = $(event.target).select2('data')[0] || {};
      const id = event.target.value;
      if (String(id) !== String(this.draft.hiker_id)) {
        this.draft.phone = data.phone || ''; this.draft.email = data.email || '';
      }
      this.draft.hiker_id = id;
      this.draft.label = event.target.selectedOptions[0]?.textContent || '';
    },
    saveParticipant() {
      if (this.commitParticipant()) this.syncParticipantPicker();
      else this.focusParticipantEditor();
    },
    openParticipant(uid) {
      if (this.editingId === uid) { this.focusParticipantEditor(); return; }
      if (this.hasPendingParticipant()) { this.participantError = 'participant_pending'; this.focusParticipantEditor(); return; }
      if (this.editParticipant(uid)) { this.syncParticipantPicker(); this.focusParticipantEditor(); }
    },
    cancelParticipantEdit() { this.clearParticipantEditor(); this.syncParticipantPicker(); },
    switchParticipantSource() { this.changeParticipantSource(); this.syncParticipantPicker(); },
    deleteParticipant(uid) {
      const editing = this.editingId === uid;
      this.removeParticipant(uid);
      if (editing) this.syncParticipantPicker();
    },
    focusParticipantEditor() {
      this.$refs.participantEditor.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      this.$nextTick(() => {
        if (this.participantError === 'participant_phone_long') this.$refs.participantPhone.focus();
        else if (this.participantError === 'participant_email_invalid') this.$refs.participantEmail.focus();
        else if (this.draft.source === 'new') this.$refs.participantName.focus();
        else this.$refs.participantEditor.querySelector('.select2-selection')?.focus();
      });
    },
    guardParticipants(event) {
      if (!this.hasPendingParticipant() && this.rows.length > 0) return;
      event.preventDefault(); event.stopImmediatePropagation();
      this.participantError = this.hasPendingParticipant() ? 'participant_pending' : 'participants_required';
      this.focusParticipantEditor();
    },
    changeCamp(value) {
      destroySelects(this.$refs.trailWrap);
      const select = this.$refs.trailSelect;
      select.replaceChildren(new Option('', ''));
      const url = new URL(select.dataset.optionsUrl, location.origin);
      if (value) url.searchParams.set('basecamp_id', value); else url.searchParams.delete('basecamp_id');
      select.dataset.optionsUrl = url.href;
      this.$nextTick(() => initializeSelects(this.$refs.trailWrap));
    },
    resetRows() { this.rows = []; this.leader = 0; this.cancelParticipantEdit(); },
    destroy() { if (this.$refs.participantEditor) destroySelects(this.$refs.participantEditor); },
  }));
  window.addEventListener('admin-saved', ({ detail }) => {
    if (detail.resources === 'reservations' && detail.form.dataset.successUrl) {
      const target = new URL(detail.form.dataset.successUrl, location.origin);
      if (target.origin === location.origin) location.assign(target.href);
      return;
    }
    const page = document.querySelector('[data-reservation-detail]');
    if (page && detail.resources === 'reservations' && String(detail.payload.data?.id) === page.dataset.reservationDetail) location.reload();
  });
}
