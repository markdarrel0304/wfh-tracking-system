import test from 'node:test';
import assert from 'node:assert/strict';
import { createEmployeeDashboard } from '../../resources/js/employee-dashboard.js';

const config = {
    today: '2026-12-10',
    days: ['2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11', '2026-12-12', '2026-12-13'],
    requests: [{ id: 1, status: 'approved' }, { id: 2, status: 'pending' }, { id: 3, status: 'rejected' }],
};

test('day selection stays within the displayed week and can return to today', () => {
    const dashboard = createEmployeeDashboard(config);
    assert.equal(dashboard.selectedDate, config.today);
    dashboard.selectDay('2026-12-11');
    assert.equal(dashboard.selectedDate, '2026-12-11');
    dashboard.selectDay('2027-01-01');
    assert.equal(dashboard.selectedDate, '2026-12-11');
    dashboard.selectDay(config.today);
    assert.equal(dashboard.selectedDate, config.today);
});

test('request filters match the recent rows and include an empty result', () => {
    const dashboard = createEmployeeDashboard(config);
    assert.equal(dashboard.filteredRequests.length, 3);
    dashboard.requestStatus = 'pending';
    assert.equal(dashboard.showRequest(1), false);
    assert.equal(dashboard.showRequest(2), true);
    dashboard.requestStatus = 'cancelled';
    assert.equal(dashboard.filteredRequests.length, 0);
    dashboard.requestStatus = 'all';
    assert.equal(dashboard.filteredRequests.length, 3);
});

test('activity switches preserve the selected day and filter', () => {
    const dashboard = createEmployeeDashboard(config);
    dashboard.requestStatus = 'approved';
    dashboard.setActivity('updates');
    assert.equal(dashboard.activity, 'updates');
    dashboard.setActivity('unknown');
    assert.equal(dashboard.activity, 'updates');
    dashboard.setActivity('requests');
    assert.equal(dashboard.requestStatus, 'approved');
    assert.equal(dashboard.selectedDate, config.today);
});

test('week keyboard navigation selects and focuses a day', () => {
    const dashboard = createEmployeeDashboard(config);
    dashboard.$nextTick = callback => callback();
    let focused = '';
    dashboard.root = { querySelector: selector => ({ focus() { focused = selector; } }) };
    dashboard.handleDayKey({ key: 'ArrowRight', preventDefault() {} }, 3);
    assert.equal(dashboard.selectedDate, '2026-12-11');
    assert.match(focused, /2026-12-11/);
    dashboard.handleDayKey({ key: 'Home', preventDefault() {} }, 4);
    assert.equal(dashboard.selectedDate, '2026-12-07');
});

test('rapid date selection immediately updates one preview without resetting activity filters', () => {
    const dashboard = createEmployeeDashboard({ ...config, dayDetails: {
        '2026-12-10': { label: 'Thu, Dec 10', description: 'No approved WFH for this day.', url: '/schedule?date=2026-12-10' },
        '2026-12-11': { label: 'Fri, Dec 11', description: 'Approved WFH · 8:00 AM – 5:00 PM', url: '/schedule?date=2026-12-11' },
    } });
    dashboard.requestStatus = 'pending';
    for (let index = 0; index < 50; index++) {
        dashboard.selectDay('2026-12-11');
        assert.equal(dashboard.selectedDay.label, 'Fri, Dec 11');
        dashboard.selectDay('2026-12-10');
        assert.equal(dashboard.selectedDay.label, 'Thu, Dec 10');
    }
    assert.equal(dashboard.requestStatus, 'pending');
    assert.equal(dashboard.selectedDay.url, '/schedule?date=2026-12-10');
});
