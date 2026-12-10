import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createWfhRequestGuide, guideStepError } from '../../resources/js/wfh-request-guide.js';

function guide(options = {}, storage = new Map()) {
    const instance = createWfhRequestGuide({ userId: 1, isFirstRequest: true, ...options });
    instance.storage = {
        getItem: (key) => storage.get(key),
        setItem: (key, value) => storage.set(key, value),
    };
    instance.$nextTick = () => {};
    instance.init();
    return instance;
}

test('only first-time users automatically see the guide', () => {
    assert.equal(guide().visible, true);
    assert.equal(guide({ isFirstRequest: false }).visible, false);
    assert.equal(guide({ hasErrors: true }).visible, false);
});

test('skipping is remembered per user and replay is available', () => {
    const storage = new Map();
    const first = guide({}, storage);
    first.dismiss();
    assert.equal(guide({}, storage).visible, false);
    assert.equal(guide({ userId: 2 }, storage).visible, true);
    first.start();
    assert.equal(first.visible, true);
    assert.equal(first.step, 0);
});

test('next and back stay in bounds and finishing only dismisses the guide', () => {
    const instance = guide();
    instance.values = { request_type: 'Work From Home', date_from: '2026-12-10', date_to: '2026-12-11', start_time: '08:00', end_time: '17:00', reason: 'Complete the report.', supporting_document: null };
    instance.previous();
    assert.equal(instance.step, 0);
    for (let index = 0; index < instance.steps.length - 1; index++) {
        instance.next();
    }
    assert.equal(instance.visible, true);
    instance.next();
    assert.equal(instance.visible, false);
    assert.equal(instance.step, instance.steps.length - 1);
});

test('schedule requires one day and valid working hours', () => {
    const values = { date_from: '2026-12-10', date_to: '2026-12-11', start_time: '08:00', end_time: '17:00' };
    assert.equal(guideStepError(1, values), '');
    assert.notEqual(guideStepError(1, { ...values, date_from: '' }), '');
    assert.notEqual(guideStepError(1, { ...values, end_time: '07:00' }), '');
    assert.notEqual(guideStepError(1, { ...values, end_time: '08:00' }), '');
});

test('reason and optional attachment are checked without submitting', () => {
    assert.notEqual(guideStepError(2, { reason: '  ' }), '');
    assert.notEqual(guideStepError(2, { reason: 'a'.repeat(501) }), '');
    assert.equal(guideStepError(3, { supporting_document: null }), '');
    assert.notEqual(guideStepError(3, { supporting_document: { name: 'proof.pdf', size: 3 * 1024 * 1024 } }), '');
    assert.notEqual(guideStepError(3, { supporting_document: { name: 'proof.exe', size: 100 } }), '');
});

test('the guide can be explored without choosing dates, hours, a reason, or a file', () => {
    const instance = guide();
    instance.goTo(1);
    instance.next();
    assert.equal(instance.step, 2);
    assert.equal(instance.error, '');
    instance.next();
    instance.next();
    assert.equal(instance.step, 4);
    assert.equal(instance.visible, true);
    assert.equal(instance.error, '');
    assert.equal(instance.values.start_time, '');
    instance.next();
    assert.equal(instance.visible, false);
});

test('free navigation preserves entered values and clears previous submission errors', () => {
    const instance = guide();
    instance.values.reason = 'Existing draft';
    instance.error = 'Choose your working hours.';
    instance.goTo(2);
    assert.equal(instance.values.reason, 'Existing draft');
    assert.equal(instance.error, '');
    instance.previous();
    instance.next();
    assert.equal(instance.values.reason, 'Existing draft');
});

test('even invalid draft values do not stop the walkthrough', () => {
    const instance = guide();
    instance.values.start_time = '17:00';
    instance.values.end_time = '08:00';
    instance.values.supporting_document = { name: 'unsupported.exe', size: 100 };
    instance.goTo(1);
    instance.next();
    assert.equal(instance.step, 2);
    instance.goTo(3);
    instance.next();
    assert.equal(instance.step, 4);
    assert.equal(instance.error, '');
});

test('submitting from review returns to missing fields instead of sending the form', () => {
    const instance = guide();
    instance.goTo(4);
    let prevented = false;
    instance.prepareSubmission({ preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(instance.step, 1);
    assert.equal(instance.isComplete(1), false);
});

test('a completed draft must reach review before normal submission is allowed', () => {
    const instance = guide();
    instance.values = { request_type: 'Work From Home', date_from: '2026-12-10', date_to: '2026-12-10', start_time: '08:00', end_time: '17:00', reason: 'Complete the report.', supporting_document: null };
    let prevented = false;
    instance.prepareSubmission({ preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(instance.step, 4);
    prevented = false;
    instance.prepareSubmission({ preventDefault() { prevented = true; } });
    assert.equal(prevented, false);
    assert.equal(instance.isComplete(1), true);
});

test('blocked browser storage does not prevent the form or guide working', () => {
    const instance = createWfhRequestGuide({ userId: 1, isFirstRequest: true });
    instance.storage = {
        getItem() { throw new Error('Storage blocked'); },
        setItem() { throw new Error('Storage blocked'); },
    };
    instance.init();
    assert.equal(instance.visible, true);
    assert.doesNotThrow(() => instance.dismiss());
    assert.equal(instance.visible, false);
});

test('remote and hybrid arrangements are not supported', () => {
    assert.notEqual(guideStepError(0, { request_type: 'Remote Work' }), '');
    assert.notEqual(guideStepError(0, { request_type: 'Hybrid Work' }), '');
});

test('step animations follow navigation direction and respect reduced motion', () => {
    const instance = guide();
    const animations = [];
    const scrolls = [];
    let focused = false;
    const panel = { animate: (frames) => animations.push(frames), getAnimations: () => [] };
    instance.$nextTick = callback => callback();
    instance.root = {
        querySelector(selector) {
            if (selector === '[data-wfh-request]') { return null; }
            if (selector === '.wfh-request-form') { return { scrollIntoView: options => scrolls.push(options) }; }
            if (selector === '[data-guide-heading]') { return { focus() { focused = true; } }; }
            return panel;
        },
        querySelectorAll: () => [],
    };
    const previousMatchMedia = globalThis.matchMedia;
    try {
        globalThis.matchMedia = () => ({ matches: false });
        instance.goTo(2);
        assert.equal(animations.length, 3);
        assert.equal(animations[0][0].transform, 'translateX(14px)');
        assert.equal(focused, true);
        instance.previous();
        assert.equal(animations[3][0].transform, 'translateX(-14px)');
        globalThis.matchMedia = () => ({ matches: true });
        instance.next();
        assert.equal(animations.length, 6);
        assert.equal(scrolls.at(-1).behavior, 'auto');
    } finally {
        if (previousMatchMedia) { globalThis.matchMedia = previousMatchMedia; }
        else { delete globalThis.matchMedia; }
    }
});
