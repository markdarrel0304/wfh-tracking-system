import test from 'node:test';
import assert from 'node:assert/strict';
import { calendarDays, createWorkspaceDatePicker, createProfileWeekCalendar } from '../../resources/js/workspace-calendar.js';

test('the month grid has exactly six Monday-first weeks and correctly dated neighbours', () => {
    const days = calendarDays(2026, 12, '2026-12-09', '2026-12-09');
    assert.equal(days.length, 42);
    assert.equal(days[0].date, '2026-11-30');
    assert.equal(days.at(-1).date, '2027-01-10');
    assert.equal(days.filter(day => day.isCurrentMonth).length, 31);
    assert.equal(days.find(day => day.isSelected).date, '2026-12-09');
    assert.equal(days.find(day => day.isToday).day, 9);
    assert.equal(calendarDays(2026, 2)[0].date, '2026-01-26');
});

test('leap days and date bounds are represented correctly', () => {
    assert.equal(calendarDays(2024, 2).filter(day => day.isCurrentMonth).length, 29);
    assert.equal(calendarDays(2025, 2).filter(day => day.isCurrentMonth).length, 28);
    const days = calendarDays(2026, 12, '', '', '2026-12-02', '2026-12-08');
    assert.equal(days.find(day => day.date === '2026-12-01').isDisabled, true);
    assert.equal(days.find(day => day.date === '2026-12-08').isDisabled, false);
    assert.equal(days.find(day => day.date === '2026-12-09').isDisabled, true);
});

test('opening an empty date field does not silently choose today', () => {
    const picker = createWorkspaceDatePicker({ today: '2026-12-09', years: [2026, 2027] });
    assert.equal(picker.selectedDate, '');
    assert.equal(picker.month, 12);
    picker.moveMonth(1);
    assert.equal(picker.year, 2027);
    assert.equal(picker.month, 1);
    picker.moveMonth(-1);
    assert.equal(picker.month, 12);
});

test('birthday selection rejects future and invalid dates, and can be cleared', () => {
    const picker = createWorkspaceDatePicker({ today: '2026-12-09', minDate: '1926-01-01', maxDate: '2026-12-08' });
    picker.select('2026-12-09');
    assert.equal(picker.selectedDate, '');
    picker.select('2025-02-29');
    assert.equal(picker.selectedDate, '');
    picker.select('2000-02-29');
    assert.equal(picker.selectedDate, '2000-02-29');
    assert.equal(picker.year, 2000);
    picker.clear();
    assert.equal(picker.selectedDate, '');
});

test('selection updates the submitted input and notifies surrounding forms', () => {
    const picker = createWorkspaceDatePicker({ today: '2026-12-09' });
    const notifications = [];
    picker.$refs = { value: { value: '', dispatchEvent: event => notifications.push([event.type, event.bubbles]) } };
    picker.select('2026-12-10');
    assert.equal(picker.$refs.value.value, '2026-12-10');
    assert.deepEqual(notifications, [['input', true], ['change', true]]);
    assert.equal(picker.isOpen, false);
});

test('keyboard date navigation crosses month boundaries and follows date bounds', () => {
    const picker = createWorkspaceDatePicker({ today: '2026-12-09', maxDate: '2027-01-01' });
    picker.$nextTick = callback => callback();
    let focus = '';
    picker.root = { querySelector: selector => ({ focus() { focus = selector; } }) };
    picker.handleDayKey({ key: 'ArrowRight', preventDefault() {} }, '2026-12-31');
    assert.equal(picker.month, 1);
    assert.equal(picker.year, 2027);
    assert.match(focus, /2027-01-01/);
    picker.handleDayKey({ key: 'ArrowRight', preventDefault() {} }, '2027-01-01');
    assert.match(focus, /2027-01-01/);
    assert.equal(picker.selectedDate, '');
});

test('the profile week calendar selects a day without leaving the profile', () => {
    const calendar = createProfileWeekCalendar({ today: '2026-12-09', days: [{ date: '2026-12-08' }, { date: '2026-12-09' }] });
    assert.equal(calendar.selectedDate, '2026-12-09');
    calendar.selectDay('2026-12-08');
    assert.equal(calendar.selectedDate, '2026-12-08');
    calendar.selectDay('2027-01-01');
    assert.equal(calendar.selectedDate, '2026-12-08');
});

test('a calendar with too little room moves its trigger into view instead of clipping above the header', () => {
    const picker = createWorkspaceDatePicker({ today: '2026-12-09' });
    let top = 378;
    let scrolled = false;
    picker.root = { closest: () => ({ getBoundingClientRect: () => ({ top: 78, bottom: 710 }) }) };
    picker.$refs = {
        trigger: { getBoundingClientRect: () => ({ top, bottom: top + 44, height: 44, left: 300 }), scrollIntoView() { scrolled = true; top = 78; } },
        panel: { style: {}, getBoundingClientRect: () => ({ height: 450 }) },
    };
    picker.positionPopover();
    assert.equal(scrolled, true);
    assert.equal(picker.opensAbove, false);
    assert.equal(picker.$refs.panel.style.maxHeight, '564px');
});
