import test from 'node:test';
import assert from 'node:assert/strict';
import { createParticipantEditor } from '../../resources/js/admin/reservation-participants.js';

const addName = (state, name) => { state.draft.full_name = name; assert.equal(state.commitParticipant(), true); };

test('entry is staged separately and only added to the table on explicit commit', () => {
  const state = createParticipantEditor();
  state.seedParticipants({ rows: [{ hiker_id: '', full_name: '' }], leader: 0 });
  assert.equal(state.rows.length, 0);
  state.draft.full_name = '  New Hiker  ';
  assert.equal(state.hasPendingParticipant(), true);
  assert.equal(state.rows.length, 0);
  assert.equal(state.commitParticipant(), true);
  assert.equal(state.rows[0].full_name, 'New Hiker');
  assert.equal(state.hasPendingParticipant(), false);
  assert.equal(state.draft.full_name, '');
});

test('editing is isolated, cancelling restores the original, and updates preserve row identity', () => {
  const state = createParticipantEditor(); addName(state, 'Original');
  const uid = state.rows[0].uid;
  state.editParticipant(uid); state.draft.full_name = 'Unsaved';
  assert.equal(state.rows[0].full_name, 'Original');
  state.clearParticipantEditor(); assert.equal(state.rows[0].full_name, 'Original');
  state.editParticipant(uid); state.draft.full_name = 'Changed'; state.commitParticipant();
  assert.equal(state.rows.length, 1); assert.equal(state.rows[0].uid, uid); assert.equal(state.rows[0].full_name, 'Changed');
});

test('removing a row preserves the leader and an edit still targets its stable row ID', () => {
  const state = createParticipantEditor();
  addName(state, 'One'); addName(state, 'Two'); addName(state, 'Three');
  state.leader = 2;
  const uid = state.rows[2].uid;
  state.editParticipant(uid); state.draft.full_name = 'Three edited';
  state.removeParticipant(state.rows[0].uid);
  assert.equal(state.leader, 1); state.commitParticipant();
  assert.equal(state.rows[1].uid, uid); assert.equal(state.rows[1].full_name, 'Three edited');
  state.removeParticipant(uid); assert.equal(state.leader, 0);
  state.removeParticipant(state.rows[0].uid); assert.deepEqual(state.rows, []);
});

test('existing scoped profiles reject canonical duplicate IDs but allow editing the same selection', () => {
  const state = createParticipantEditor();
  state.seedParticipants({ rows: [{ hiker_id: '9007199254740993', label: 'Existing', full_name: '' }], leader: 0 });
  state.draft = { source: 'existing', hiker_id: '09007199254740993', label: 'Duplicate', full_name: '' };
  assert.equal(state.commitParticipant(), false); assert.equal(state.participantError, 'duplicate_participant');
  state.clearParticipantEditor(); state.editParticipant(state.rows[0].uid);
  assert.equal(state.commitParticipant(), true); assert.equal(state.rows.length, 1);
  assert.equal(state.rows[0].hiker_id, '9007199254740993');
});

test('invalid names/selections are not committed and the 200-row limit still permits edits', () => {
  const state = createParticipantEditor();
  assert.equal(state.commitParticipant(), false); assert.equal(state.participantError, 'name_required');
  state.draft.full_name = 'x'.repeat(256); assert.equal(state.commitParticipant(), false);
  state.draft.source = 'existing'; state.draft.hiker_id = ''; assert.equal(state.commitParticipant(), false);
  assert.equal(state.participantError, 'pick_hiker');
  state.clearParticipantEditor();
  for (let i = 0; i < 200; i++) addName(state, 'Hiker ' + i);
  state.draft.full_name = 'Overflow'; assert.equal(state.commitParticipant(), false); assert.equal(state.participantError, 'participant_limit');
  state.editParticipant(state.rows[199].uid); state.draft.full_name = 'Last edited'; assert.equal(state.commitParticipant(), true);
  assert.equal(state.rows.length, 200);
});

test('changing profile source clears stale identity without changing the selected row before commit', () => {
  const state = createParticipantEditor();
  state.seedParticipants({ rows: [{ hiker_id: '42', label: 'Existing', full_name: '' }], leader: 0 });
  state.editParticipant(state.rows[0].uid); state.draft.source = 'new'; state.changeParticipantSource();
  assert.equal(state.draft.hiker_id, ''); assert.equal(state.rows[0].hiker_id, '42');
  state.draft.full_name = 'Replacement'; state.commitParticipant();
  assert.equal(state.rows[0].hiker_id, ''); assert.equal(state.rows[0].full_name, 'Replacement');
});

test('contact entry is staged, retained through editing, and cleared when changing source', () => {
  const state = createParticipantEditor();
  state.draft.phone = '0812'; assert.equal(state.hasPendingParticipant(), true);
  state.draft.full_name = 'Contact'; state.draft.email = ' test@example.test ';
  assert.equal(state.commitParticipant(), true);
  assert.equal(state.rows[0].phone, '0812'); assert.equal(state.rows[0].email, 'test@example.test');
  state.editParticipant(state.rows[0].uid); state.draft.phone = '+62 812';
  state.clearParticipantEditor(); assert.equal(state.rows[0].phone, '0812');
  state.editParticipant(state.rows[0].uid); assert.equal(state.draft.email, 'test@example.test');
  state.draft.source = 'existing'; state.changeParticipantSource();
  assert.equal(state.draft.phone, ''); assert.equal(state.draft.email, '');
});

test('invalid contact lengths and email format cannot enter the staged list', () => {
  const state = createParticipantEditor(); state.draft.full_name = 'Test';
  state.draft.phone = '0'.repeat(41); assert.equal(state.commitParticipant(), false);
  assert.equal(state.participantError, 'participant_phone_long');
  state.draft.phone = ''; state.draft.email = 'invalid'; assert.equal(state.commitParticipant(), false);
  assert.equal(state.participantError, 'participant_email_invalid'); assert.equal(state.rows.length, 0);
  state.draft.email = ''; assert.equal(state.commitParticipant(), true);
});
