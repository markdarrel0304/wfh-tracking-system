const allowedExtensions = /\.(pdf|docx?)$/i;

export function createAccomplishmentComposer(config = {}) {
    return {
        date: config.date ?? '',
        files: [],
        error: '',
        busy: false,
        isDragging: false,
        dragDepth: 0,
        progress: 0,
        processing: false,
        progressKnown: false,

        get step() {
            return !this.date ? 1 : (this.files.length ? 3 : 2);
        },

        get ready() {
            return !this.busy && Boolean(this.date) && this.files.length === 1;
        },

        fileError(files) {
            if (files.length !== 1) { return 'Choose one accomplishment report at a time.'; }
            if (!allowedExtensions.test(files[0].name)) { return 'Your report must be a PDF or Word document.'; }
            if (!files[0].size) { return 'Your report must not be empty.'; }
            if (files[0].size > 10 * 1024 * 1024) { return 'Your report must be 10 MB or smaller.'; }
            return '';
        },

        addFiles(incoming) {
            if (this.busy) { return; }
            const selected = Array.from(incoming);
            if (!selected.length) { return; }
            this.error = this.fileError(selected);
            if (!this.error) { this.files = selected; }
            if (this.$refs?.attachments) { this.$refs.attachments.value = ''; }
        },

        removeFile() {
            if (this.busy) { return; }
            this.files = [];
            this.error = '';
            this.$refs?.attachments?.focus();
        },

        dragEnter() {
            if (!this.busy) { this.dragDepth++; this.isDragging = true; }
        },

        dragLeave() {
            this.dragDepth = Math.max(0, this.dragDepth - 1);
            this.isDragging = this.dragDepth > 0;
        },

        dropFiles(event) {
            this.dragDepth = 0;
            this.isDragging = false;
            this.addFiles(event.dataTransfer.files);
        },

        fileSize(bytes) {
            return bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
        },

        updateProgress(event) {
            if (!event.lengthComputable || !event.total) { return; }
            this.progressKnown = true;
            this.progress = Math.min(100, Math.round(event.loaded / event.total * 100));
            this.processing = event.loaded >= event.total;
        },

        handleFailure(status, payload = {}) {
            this.busy = false;
            this.processing = false;
            this.progress = 0;
            this.progressKnown = false;
            const validationMessages = Object.values(payload.errors ?? {}).flat();
            if (status === 422 && validationMessages.length) {
                this.error = validationMessages.join(' ');
            } else if (status === 419 || status === 401) {
                this.error = 'Your session expired. Refresh the page, sign in if needed, and choose your report again.';
            } else if (status === 413) {
                this.error = 'The server rejected this file because it is too large. Choose a smaller report.';
            } else if (status === 403 || status === 404) {
                this.error = 'This report is no longer available to update. Refresh the page and check your reports.';
            } else {
                this.error = 'We could not confirm your submission. Check your report history before trying again.';
            }
            this.$nextTick?.(() => this.$refs?.error?.focus());
        },

        prepareSubmission(event) {
            if (typeof XMLHttpRequest === 'undefined') { return; }
            event.preventDefault();
            if (this.busy) { return; }
            const form = event.currentTarget;
            if (!form.reportValidity()) { return; }
            this.error = this.files.length ? this.fileError(this.files) : 'Upload your completed accomplishment report.';
            if (this.error) { return; }

            const data = new FormData(form);
            data.delete('attachments[]');
            data.append('attachments[]', this.files[0]);
            this.busy = true;
            this.progress = 0;
            this.progressKnown = false;
            this.processing = false;
            const request = new XMLHttpRequest();
            request.open('POST', form.action);
            request.setRequestHeader('Accept', 'application/json');
            request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            request.timeout = 120000;
            request.upload.addEventListener('progress', progress => this.updateProgress(progress));
            request.upload.addEventListener('load', () => { this.processing = true; });
            request.addEventListener('load', () => {
                let payload = {};
                try { payload = JSON.parse(request.responseText); } catch { /* Non-JSON server responses use the recovery message. */ }
                if (request.status >= 200 && request.status < 300 && payload.redirect) {
                    const redirect = new URL(payload.redirect, window.location.href);
                    if (redirect.origin === window.location.origin) { window.location.assign(redirect.href); return; }
                }
                this.handleFailure(request.status, payload);
            });
            for (const type of ['error', 'timeout', 'abort']) {
                request.addEventListener(type, () => this.handleFailure(0));
            }
            request.send(data);
        },
    };
}
