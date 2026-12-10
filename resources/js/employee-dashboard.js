export function createEmployeeDashboard(config = {}) {
    const days = config.days ?? [];
    const dayDetails = config.dayDetails ?? {};
    return {
        root: null,
        today: config.today ?? '',
        selectedDate: days.includes(config.today) ? config.today : (days[0] ?? ''),
        activity: 'requests',
        requestStatus: 'all',
        requests: config.requests ?? [],

        init() { this.root = this.$el; },

        get selectedDay() {
            return dayDetails[this.selectedDate] ?? null;
        },

        get filteredRequests() {
            return this.requests.filter(request => this.requestStatus === 'all' || request.status === this.requestStatus);
        },

        showRequest(id) {
            return this.filteredRequests.some(request => request.id === id);
        },

        selectDay(date) {
            if (days.includes(date)) { this.selectedDate = date; }
        },

        setActivity(activity) {
            if (['requests', 'updates'].includes(activity)) { this.activity = activity; }
        },

        handleDayKey(event, index) {
            const target = { ArrowRight: (index + 1) % days.length, ArrowLeft: (index + days.length - 1) % days.length, Home: 0, End: days.length - 1 }[event.key];
            if (target === undefined || !days[target]) { return; }
            event.preventDefault();
            this.selectDay(days[target]);
            this.$nextTick?.(() => this.root?.querySelector(`[data-dashboard-day="${this.selectedDate}"]`)?.focus({ preventScroll: true }));
        },
    };
}
