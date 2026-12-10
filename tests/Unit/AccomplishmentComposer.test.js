import test from 'node:test';
import assert from 'node:assert/strict';
import { createAccomplishmentComposer } from '../../resources/js/accomplishment-composer.js';

const file = (name = 'report.pdf', size = 1024) => ({ name, size });

test('submission requires a date and one report, without title or summary', () => {
    const form = createAccomplishmentComposer({ date: '2026-12-09' });
    assert.equal(form.ready, false);
    assert.equal(form.step, 2);
    form.addFiles([file()]);
    assert.equal(form.ready, true);
    assert.equal(form.step, 3);
    form.date = '';
    assert.equal(form.ready, false);
    assert.equal(form.step, 1);
});

test('choosing a replacement report replaces the selected file', () => {
    const form = createAccomplishmentComposer({ date: '2026-12-09' });
    form.addFiles([file()]);
    form.addFiles([file('revision.docx')]);
    assert.equal(form.files.length, 1);
    assert.equal(form.files[0].name, 'revision.docx');
    form.removeFile();
    assert.equal(form.ready, false);
});

test('unsupported, empty, oversized and multiple files are rejected without losing the selected report', () => {
    const form = createAccomplishmentComposer({ date: '2026-12-09' });
    form.addFiles([file()]);
    for (const incoming of [[file('image.png')], [file('empty.pdf', 0)], [file('large.pdf', 10485761)], [file(), file('other.pdf')]]) {
        form.addFiles(incoming);
        assert.ok(form.error);
        assert.equal(form.files[0].name, 'report.pdf');
    }
    form.addFiles([file('valid.DOC', 10485760)]);
    assert.equal(form.error, '');
    assert.equal(form.ready, true);
});

test('upload feedback distinguishes transfer from server processing', () => {
    const form = createAccomplishmentComposer();
    form.updateProgress({ lengthComputable: true, loaded: 25, total: 100 });
    assert.equal(form.progress, 25);
    assert.equal(form.processing, false);
    form.updateProgress({ lengthComputable: true, loaded: 100, total: 100 });
    assert.equal(form.progress, 100);
    assert.equal(form.processing, true);
});

test('validation and expired-session failures unlock the form and retain its file', () => {
    const form = createAccomplishmentComposer({ date: '2026-12-09' });
    form.addFiles([file()]);
    form.busy = true;
    form.handleFailure(422, { errors: { 'attachments.0': ['Choose a Word document.'] } });
    assert.equal(form.error, 'Choose a Word document.');
    assert.equal(form.busy, false);
    assert.equal(form.files.length, 1);
    form.handleFailure(419);
    assert.match(form.error, /session/i);
});

test('busy uploads cannot replace or remove the selected report', () => {
    const form = createAccomplishmentComposer({ date: '2026-12-09' });
    form.addFiles([file()]);
    form.busy = true;
    form.addFiles([file('replacement.docx')]);
    form.removeFile();
    assert.equal(form.files[0].name, 'report.pdf');
});

test('submission sends the chosen file and preserves form data; failures allow retry without duplicate requests', () => {
    const originalRequest = globalThis.XMLHttpRequest;
    const originalFormData = globalThis.FormData;
    const requests = [];
    class FakeRequest {
        constructor() { this.listeners = {}; this.upload = { addEventListener() {} }; requests.push(this); }
        open(method, url) { this.method = method; this.url = url; }
        setRequestHeader() {}
        addEventListener(name, callback) { this.listeners[name] = callback; }
        send(data) { this.data = data; }
    }
    globalThis.XMLHttpRequest = FakeRequest;
    globalThis.FormData = class {
        constructor(form) { this.fields = { ...form.fields }; }
        delete(key) { delete this.fields[key]; }
        append(key, value) { this.fields[key] = value; }
    };
    try {
        const composer = createAccomplishmentComposer({ date: '2026-12-09' });
        const chosen = file();
        composer.addFiles([chosen]);
        const event = { currentTarget: { action: '/accomplishments/reports', reportValidity: () => true, fields: { _token: 'csrf', date: '2026-12-09', 'attachments[]': '' } }, preventDefault() {} };
        composer.prepareSubmission(event);
        composer.prepareSubmission(event);
        assert.equal(requests.length, 1);
        assert.equal(requests[0].data.fields['attachments[]'], chosen);
        assert.equal(requests[0].data.fields._token, 'csrf');
        requests[0].listeners.error();
        assert.equal(composer.busy, false);
        assert.match(composer.error, /history/);
        composer.prepareSubmission(event);
        assert.equal(requests.length, 2);
        requests[1].status = 422;
        requests[1].responseText = JSON.stringify({ errors: { date: ['Choose a valid date.'] } });
        requests[1].listeners.load();
        assert.equal(composer.error, 'Choose a valid date.');
        assert.equal(composer.busy, false);
        assert.equal(composer.files[0], chosen);
    } finally {
        if (originalRequest === undefined) { delete globalThis.XMLHttpRequest; } else { globalThis.XMLHttpRequest = originalRequest; }
        globalThis.FormData = originalFormData;
    }
});
