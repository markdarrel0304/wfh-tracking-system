import test from 'node:test';
import assert from 'node:assert/strict';
import { createProfileEditor } from '../../resources/js/profile-editor.js';

const savedValues = { first_name: 'Mia', last_name: 'Santos', phone: '09123456789', emergency_contact_name: 'Noah' };
const event = () => ({ target: { querySelector: () => null }, prevented: false, preventDefault() { this.prevented = true; } });

test('edits are tracked across sections and reset restores saved information', () => {
    const editor = createProfileEditor({ values: savedValues });
    assert.equal(editor.isDirty, false);
    editor.values.phone = '09987654321';
    editor.setTab('emergency');
    editor.values.emergency_contact_name = 'Lea';
    editor.setTab('work');
    assert.equal(editor.isDirty, true);
    assert.equal(editor.values.phone, '09987654321');
    editor.resetChanges();
    assert.equal(editor.values.phone, savedValues.phone);
    assert.equal(editor.values.emergency_contact_name, 'Noah');
    assert.equal(editor.isDirty, false);
});

test('old input remains unsaved and null optional fields become usable empty values', () => {
    const editor = createProfileEditor({ savedValues, values: { ...savedValues, phone: 'Changed', address: null }, activeTab: 'emergency' });
    assert.equal(editor.activeTab, 'emergency');
    assert.equal(editor.values.address, '');
    assert.equal(editor.isDirty, true);
    editor.resetChanges();
    assert.equal(editor.isDirty, false);
});

test('keyboard navigation changes sections without losing edits', () => {
    const editor = createProfileEditor({ values: savedValues });
    editor.$nextTick = callback => callback();
    let focused = '';
    editor.$el = { querySelector: selector => ({ focus() { focused = selector; } }) };
    editor.init();
    editor.$el = { querySelector() { throw new Error('The event element is not the profile root.'); } };
    const key = { key: 'ArrowRight', preventDefault() {} };
    editor.handleTabKey(key, 0);
    assert.equal(editor.activeTab, 'emergency');
    assert.match(focused, /emergency/);
    editor.handleTabKey({ ...key, key: 'End' }, 1);
    assert.equal(editor.activeTab, 'security');
    editor.setTab('invalid-section');
    assert.equal(editor.activeTab, 'security');
});

test('invalid photos are rejected without creating a preview or leaving a file selected', () => {
    const editor = createProfileEditor({ values: savedValues });
    editor.$refs = { photo: { value: 'selected' } };
    editor.choosePhoto({ target: { files: [{ name: 'wrong.svg', type: 'image/svg+xml', size: 100 }] } });
    assert.match(editor.photoError, /JPG|PNG/);
    assert.equal(editor.$refs.photo.value, '');
    assert.equal(editor.previewUrl, '');
    editor.choosePhoto({ target: { files: [{ name: 'large.png', type: 'image/png', size: 2 * 1024 * 1024 + 1 }] } });
    assert.match(editor.photoError, /2 MB/);
});

test('photo previews can be cancelled and old object URLs are released', () => {
    const editor = createProfileEditor({ values: savedValues });
    editor.$refs = { photo: { value: 'selected' } };
    const create = URL.createObjectURL;
    const revoke = URL.revokeObjectURL;
    const revoked = [];
    URL.createObjectURL = () => 'blob:photo-preview';
    URL.revokeObjectURL = value => revoked.push(value);
    try {
        editor.choosePhoto({ target: { files: [{ name: 'photo.png', type: 'image/png', size: 100 }] } });
        assert.equal(editor.isDirty, true);
        assert.equal(editor.photoName, 'photo.png');
        assert.equal(editor.$refs.photo.value, 'selected');
        editor.clearPhoto();
        assert.deepEqual(revoked, ['blob:photo-preview']);
        assert.equal(editor.isDirty, false);
        assert.equal(editor.$refs.photo.value, '');
    } finally {
        URL.createObjectURL = create;
        URL.revokeObjectURL = revoke;
    }
});

test('saving brings an invalid hidden field into view and prevents duplicate saves', () => {
    const editor = createProfileEditor({ values: savedValues });
    editor.$nextTick = callback => callback();
    let validityShown = false;
    const invalid = { closest: () => ({ dataset: { profilePane: 'personal' } }), reportValidity() { validityShown = true; } };
    editor.setTab('emergency');
    const invalidEvent = event();
    invalidEvent.target.querySelector = () => invalid;
    editor.beforeSave(invalidEvent);
    assert.equal(invalidEvent.prevented, true);
    assert.equal(editor.activeTab, 'personal');
    assert.equal(validityShown, true);
    const save = event();
    editor.beforeSave(save);
    assert.equal(save.prevented, false);
    assert.equal(editor.busy, true);
    const duplicate = event();
    editor.beforeSave(duplicate);
    assert.equal(duplicate.prevented, true);
});
