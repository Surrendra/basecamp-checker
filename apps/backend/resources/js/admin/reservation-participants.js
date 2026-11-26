// Client-side draft list only. Laravel validates and persists it with the reservation.
const blankDraft = () => ({ source: 'new', hiker_id: '', full_name: '', phone: '', email: '', label: '' });
const canonicalId = value => String(value ?? '').replace(/^0+/, '');

export function createParticipantEditor() {
  return {
    rows: [], leader: 0, nextId: 0, editingId: null, draft: blankDraft(), participantError: '',
    hasPendingParticipant() {
      return this.editingId !== null || Boolean(this.draft.source === 'existing' ? this.draft.hiker_id : this.draft.full_name.trim() || (this.draft.phone || '').trim() || (this.draft.email || '').trim());
    },
    seedParticipants(seed) {
      this.rows = seed.rows.filter(row => row.hiker_id || String(row.full_name || '').trim()).map(row => ({
        ...row, phone: row.phone || '', email: row.email || '', source: row.hiker_id ? 'existing' : 'new', uid: this.nextId++,
      }));
      const leader = Number(seed.leader);
      this.leader = Number.isInteger(leader) && leader >= 0 && leader < this.rows.length ? leader : 0;
      this.clearParticipantEditor();
    },
    clearParticipantEditor() { this.draft = blankDraft(); this.editingId = null; this.participantError = ''; },
    changeParticipantSource() {
      this.draft.hiker_id = ''; this.draft.full_name = ''; this.draft.phone = ''; this.draft.email = ''; this.draft.label = ''; this.participantError = '';
    },
    editParticipant(uid) {
      const row = this.rows.find(item => item.uid === uid);
      if (!row) return false;
      this.draft = { source: row.source, hiker_id: row.hiker_id || '', full_name: row.full_name || '', phone: row.phone || '', email: row.email || '', label: row.label || '' };
      this.editingId = uid; this.participantError = ''; return true;
    },
    commitParticipant() {
      this.participantError = '';
      const index = this.editingId === null ? -1 : this.rows.findIndex(row => row.uid === this.editingId);
      if (this.editingId !== null && index < 0) return false;
      if (index < 0 && this.rows.length >= 200) { this.participantError = 'participant_limit'; return false; }
      let participant;
      if (this.draft.source === 'existing') {
        const id = canonicalId(this.draft.hiker_id);
        if (!/^[1-9]\d*$/.test(id)) { this.participantError = 'pick_hiker'; return false; }
        if (this.rows.some((row, i) => i !== index && row.source === 'existing' && canonicalId(row.hiker_id) === id)) {
          this.participantError = 'duplicate_participant'; return false;
        }
        participant = { source: 'existing', hiker_id: id, full_name: '', phone: this.draft.phone || '', email: this.draft.email || '', label: this.draft.label || '#' + id };
      } else {
        const name = this.draft.full_name.trim();
        if (!name) { this.participantError = 'name_required'; return false; }
        if ([...name].length > 255) { this.participantError = 'participant_name_long'; return false; }
        const phone = (this.draft.phone || '').trim(), email = (this.draft.email || '').trim();
        if ([...phone].length > 40) { this.participantError = 'participant_phone_long'; return false; }
        if ([...email].length > 255 || (email && !/^[^\s@]+@[^\s@]+$/.test(email))) { this.participantError = 'participant_email_invalid'; return false; }
        participant = { source: 'new', hiker_id: '', full_name: name, phone, email, label: '' };
      }
      if (index >= 0) this.rows.splice(index, 1, { ...participant, uid: this.editingId });
      else this.rows.push({ ...participant, uid: this.nextId++ });
      this.clearParticipantEditor(); return true;
    },
    removeParticipant(uid) {
      const index = this.rows.findIndex(row => row.uid === uid);
      if (index < 0) return;
      this.rows.splice(index, 1);
      if (Number(this.leader) === index) this.leader = 0;
      else if (Number(this.leader) > index) this.leader--;
      if (this.editingId === uid) this.clearParticipantEditor();
    },
  };
}
