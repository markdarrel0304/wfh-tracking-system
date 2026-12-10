const isoDate = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
const parseDate = value => {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) { return null; }
    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(year, month - 1, day);
    return isoDate(date) === value ? date : null;
};

export function calendarDays(year, month, selectedDate = '', today = '', minDate = '', maxDate = '') {
    const first = new Date(Number(year), Number(month) - 1, 1);
    const offset = (first.getDay() + 6) % 7;
    return Array.from({ length: 42 }, (_, index) => {
        const date = new Date(Number(year), Number(month) - 1, index - offset + 1);
        const value = isoDate(date);
        return { day: date.getDate(), date: value, isCurrentMonth: date.getMonth() === Number(month) - 1, isSelected: value === selectedDate, isToday: value === today, isDisabled: Boolean((minDate && value < minDate) || (maxDate && value > maxDate)) };
    });
}

export function createWorkspaceDatePicker(config = {}) {
    const today = config.today || isoDate(new Date());
    const selectedDate = parseDate(config.value) ? config.value : '';
    const initial = parseDate(selectedDate) || parseDate(config.viewDate) || parseDate(today);
    return {
        root: null,
        isOpen: false,
        selectedDate,
        focusedDate: selectedDate || today,
        today,
        year: initial.getFullYear(),
        month: initial.getMonth() + 1,
        minDate: config.minDate || '',
        maxDate: config.maxDate || '',
        opensAbove: false,
        alignsRight: false,
        init() { this.root = this.$el; },
        get days() { return calendarDays(this.year, this.month, this.selectedDate, this.today, this.minDate, this.maxDate); },
        get yearOptions() { return [...new Set([...(config.years ?? []), Number(this.year)])].map(Number).sort((a, b) => b - a); },
        get monthLabel() { return new Intl.DateTimeFormat('en', { month: 'long', year: 'numeric' }).format(new Date(Number(this.year), Number(this.month) - 1, 1)); },
        get selectedLabel() { return this.selectedDate ? this.dateLabel(this.selectedDate) : ''; },
        dateLabel(value) { const date = parseDate(value); return date ? new Intl.DateTimeFormat('en', { month: 'short', day: 'numeric', year: 'numeric' }).format(date) : ''; },
        canSelect(value) { return Boolean(parseDate(value) && (!this.minDate || value >= this.minDate) && (!this.maxDate || value <= this.maxDate)); },
        canMoveMonth(delta) {
            const first = isoDate(new Date(Number(this.year), Number(this.month) - 1 + delta, 1));
            const last = isoDate(new Date(Number(this.year), Number(this.month) + delta, 0));
            return (!this.minDate || last >= this.minDate) && (!this.maxDate || first <= this.maxDate);
        },
        moveMonth(delta) {
            if (!this.canMoveMonth(delta)) { return; }
            const date = new Date(Number(this.year), Number(this.month) - 1 + delta, 1);
            this.year = date.getFullYear(); this.month = date.getMonth() + 1;
        },
        toggle() {
            if (this.isOpen) { this.close(); return; }
            this.isOpen = true;
            const day = this.days.find(day => !day.isDisabled && (day.isSelected || day.isToday)) || this.days.find(day => day.isCurrentMonth && !day.isDisabled);
            this.$nextTick?.(() => {
                this.positionPopover();
                if (day) { this.focusDay(day.date); }
            });
        },
        positionPopover() {
            const trigger = this.$refs?.trigger;
            const panel = this.$refs?.panel;
            if (!trigger || !panel) { return; }
            const boundary = this.root?.closest?.('#workspace-content')?.getBoundingClientRect() ?? { top: 0, bottom: globalThis.innerHeight ?? 900 };
            let bounds = trigger.getBoundingClientRect();
            panel.style.maxHeight = `${Math.max(120, boundary.bottom - boundary.top - bounds.height - 24)}px`;
            const height = panel.getBoundingClientRect().height;
            let above = bounds.top - boundary.top - 8;
            let below = boundary.bottom - bounds.bottom - 8;
            if (Math.max(above, below) < height) {
                trigger.scrollIntoView({ block: 'start', behavior: 'instant' });
                bounds = trigger.getBoundingClientRect();
                above = bounds.top - boundary.top - 8;
                below = boundary.bottom - bounds.bottom - 8;
            }
            this.opensAbove = below < height && above > below;
            this.alignsRight = bounds.left + 336 > (globalThis.innerWidth ?? 1280) - 16;
        },
        close(restoreFocus = true) {
            this.isOpen = false;
            if (restoreFocus) { this.$refs?.trigger?.focus(); }
        },
        select(value) {
            if (!this.canSelect(value)) { return; }
            const date = parseDate(value);
            this.selectedDate = value;
            this.year = date.getFullYear(); this.month = date.getMonth() + 1;
            this.publish(); this.close();
        },
        clear() { this.selectedDate = ''; this.publish(); this.close(); },
        publish() {
            if (!this.$refs?.value) { return; }
            this.$refs.value.value = this.selectedDate;
            this.$refs.value.dispatchEvent(new Event('input', { bubbles: true }));
            this.$refs.value.dispatchEvent(new Event('change', { bubbles: true }));
        },
        focusDay(value) {
            this.focusedDate = value;
            this.$nextTick?.(() => this.root?.querySelector(`[data-date="${value}"]`)?.focus());
        },
        handleDayKey(event, value) {
            const date = parseDate(value);
            const offset = (date.getDay() + 6) % 7;
            const offsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7, Home: -offset, End: 6 - offset };
            if (!(event.key in offsets) && !['PageUp', 'PageDown'].includes(event.key)) { return; }
            event.preventDefault();
            if (event.key === 'PageUp' || event.key === 'PageDown') {
                const day = date.getDate(); date.setDate(1); date.setMonth(date.getMonth() + (event.key === 'PageUp' ? -1 : 1));
                date.setDate(Math.min(day, new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate()));
            } else { date.setDate(date.getDate() + offsets[event.key]); }
            const target = isoDate(date);
            if (!this.canSelect(target)) { return; }
            this.year = date.getFullYear(); this.month = date.getMonth() + 1;
            this.focusDay(target);
        },
    };
}

export function createProfileWeekCalendar(config = {}) {
    const days = config.days ?? [];
    return {
        root: null,
        selectedDate: days.some(day => day.date === config.today) ? config.today : (days[0]?.date ?? ''),
        init() { this.root = this.$el; },
        selectDay(date) { if (days.some(day => day.date === date)) { this.selectedDate = date; } },
        handleKey(event, index) {
            const target = { ArrowRight: (index + 1) % days.length, ArrowLeft: (index + days.length - 1) % days.length, Home: 0, End: days.length - 1 }[event.key];
            if (target === undefined) { return; }
            event.preventDefault(); this.selectDay(days[target].date);
            this.$nextTick(() => this.root?.querySelector(`[data-week-date="${this.selectedDate}"]`)?.focus());
        },
    };
}
