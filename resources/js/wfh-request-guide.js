export function guideStepError(step, values) {
    if (step === 0 && values.request_type !== 'Work From Home') {
        return 'Only Work From Home requests are allowed.';
    }
    if (step === 1) {
        if (!values.date_from || !values.start_time || !values.end_time) {
            return 'Choose your WFH day and both working hours before submitting.';
        }
        if (values.end_time <= values.start_time) {
            return 'The end time must be later than the start time.';
        }
    }
    if (step === 2 && (!values.reason?.trim() || values.reason.length > 500)) {
        return 'Enter a reason between 1 and 500 characters.';
    }
    const file = values.supporting_document;
    if (step === 3 && file) {
        if (file.size > 2 * 1024 * 1024) {
            return 'Choose a file no larger than 2 MB, or remove it before submitting.';
        }
        if (!/\.(pdf|doc|docx|jpe?g|png)$/i.test(file.name)) {
            return 'Choose a PDF, DOC, DOCX, JPG, or PNG file.';
        }
    }
    return '';
}

export function createWfhRequestGuide({ userId, isFirstRequest, hasErrors = false }) {
    return {
        visible: false,
        step: 0,
        direction: 1,
        error: '',
        storage: null,
        root: null,
        values: { request_type: 'Work From Home', date_from: '', start_time: '', end_time: '', reason: '', supporting_document: null },
        storageKey: `wfh-request-guide:v1:${userId}`,
        steps: [
            { label: 'WFH policy', title: 'One WFH day each week', description: 'This is a Work From Home request. Choose one day per Monday–Sunday week. Pending and approved requests reserve the week; an admin may move your day.', icon: 'M3 10 12 3l9 7M5 9v12h14V9M9 21v-7h6v7', tip: 'Start with the policy. You can explore the whole guide before entering anything.' },
            { label: 'Schedule', title: 'Plan your workday', description: 'This is where you will choose one WFH day and your start and end times. You can leave them empty while exploring the guide.', icon: 'M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2', tip: 'For your actual request, choose a week without another pending or approved WFH request.' },
            { label: 'Reason', title: 'Share your plan', description: 'Explain why you need to work from home and what you plan to accomplish. You can write this later and keep exploring now.', icon: 'm15 5 4 4M4 20l4-1L20 7l-4-4L4 15v5', tip: 'A short, specific reason helps your supervisor understand the request. Keep it within 500 characters.' },
            { label: 'Attachment', title: 'Anything to support your request?', description: 'Add a supporting document if you have one. It is optional, so you can always move to the next step.', icon: 'm8 13 7-7a3 3 0 0 1 4 4l-9 9a5 5 0 0 1-7-7l10-10m-6 12 7-7', tip: 'Accepted files: PDF, Word, JPG, or PNG, up to 2 MB. You do not need to upload a file to finish the guide.' },
            { label: 'Review', title: 'See how your request will look', description: 'This preview shows the details you have entered so far. Empty fields are fine for the walkthrough. Required details are checked when you submit.', icon: 'M9 5H5v16h14V5h-4M9 3h6v4H9V3m-1 11 3 3 5-6', tip: 'Nothing has been sent. Go back to any step, finish the guide, or complete your details before choosing Submit request.' },
        ],
        init() {
            this.root = this.$el ?? null;
            this.refreshValues();
            let dismissed = false;
            try {
                this.storage ??= window.localStorage;
                dismissed = this.storage.getItem(this.storageKey) === 'done';
            } catch {
                // Browser storage is optional; the form and guide remain usable.
            }
            this.visible = isFirstRequest && !hasErrors && !dismissed;
        },
        refreshValues() {
            const form = this.root?.querySelector('[data-wfh-request]');
            if (!form) {
                return;
            }
            for (const name of ['request_type', 'date_from', 'start_time', 'end_time', 'reason']) {
                this.values[name] = form.elements.namedItem(name)?.value ?? '';
            }
            this.values.supporting_document = form.elements.namedItem('supporting_document')?.files?.[0] ?? null;
        },
        start() {
            this.visible = true;
            this.goTo(0);
        },
        isComplete(index) {
            return index < this.steps.length - 1 && !guideStepError(index, this.values);
        },
        goTo(index) {
            this.refreshValues();
            this.root?.dispatchEvent?.(new Event('workspace-datepicker-close', { bubbles: true }));
            this.root?.querySelectorAll('.calendar-dropdown, .time-dropdown').forEach((dropdown) => dropdown.classList.add('hidden'));
            this.error = '';
            const target = Math.max(0, Math.min(this.steps.length - 1, index));
            this.direction = target >= this.step ? 1 : -1;
            this.step = target;
            this.revealStep();
        },
        next() {
            if (this.step === this.steps.length - 1) {
                this.dismiss();
                return;
            }
            this.goTo(this.step + 1);
        },
        previous() {
            this.goTo(this.step - 1);
        },
        prepareSubmission(event) {
            if (!this.visible) {
                return;
            }
            this.refreshValues();
            for (let index = 0; index < this.steps.length - 1; index++) {
                const message = guideStepError(index, this.values);
                if (message) {
                    event.preventDefault();
                    this.goTo(index);
                    this.error = message;
                    return;
                }
            }
            if (this.step !== this.steps.length - 1) {
                event.preventDefault();
                this.goTo(this.steps.length - 1);
            }
        },
        dismiss() {
            this.visible = false;
            this.error = '';
            try {
                this.storage?.setItem(this.storageKey, 'done');
            } catch {
                // Dismissing the guide must never block the request form.
            }
        },
        revealStep() {
            this.$nextTick(() => {
                const reducedMotion = globalThis.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
                this.root?.querySelector('.wfh-request-form')?.scrollIntoView({
                    behavior: reducedMotion ? 'auto' : 'smooth',
                    block: 'start',
                });
                this.root?.querySelector('[data-guide-heading]')?.focus({ preventScroll: true });
                if (reducedMotion) {
                    return;
                }
                const panel = this.root?.querySelector(this.step === 4 ? '[data-guide-review]' : `[data-guide-step="${this.step}"]`);
                const help = this.root?.querySelector('.wfh-guide-content');
                const marker = this.root?.querySelector('.wfh-step-tabs .is-current > span');
                for (const element of [panel, help, marker]) {
                    element?.getAnimations?.().forEach(animation => animation.cancel());
                }
                panel?.animate?.([
                    { opacity: 0, transform: `translateX(${this.direction * 14}px)` },
                    { opacity: 1, transform: 'translateX(0)' },
                ], { duration: 260, easing: 'cubic-bezier(.22, 1, .36, 1)' });
                help?.animate?.([
                    { opacity: 0, transform: 'translateY(8px)' },
                    { opacity: 1, transform: 'translateY(0)' },
                ], { duration: 300, easing: 'ease-out' });
                marker?.animate?.([
                    { transform: 'scale(.82)' }, { transform: 'scale(1.08)', offset: .7 }, { transform: 'scale(1)' },
                ], { duration: 280, easing: 'ease-out' });
            });
        },
    };
}
