const normalize = values => Object.fromEntries(Object.entries(values).map(([key, value]) => [key, typeof value === 'string' ? value : '']));

export function createProfileEditor(config = {}) {
    const savedValues = normalize(config.savedValues ?? config.values ?? {});
    return {
        activeTab: config.activeTab ?? 'personal',
        root: null,
        tabs: ['personal', 'emergency', 'work', 'security'],
        savedValues,
        values: normalize({ ...savedValues, ...config.values }),
        previewUrl: '',
        photoName: '',
        photoError: '',
        busy: false,
        visiblePasswords: { current_password: false, password: false, password_confirmation: false },

        init() {
            this.root = this.$el ?? null;
            if (globalThis.location?.hash === '#change-password') { this.activeTab = 'security'; }
        },

        get isDirty() {
            return Boolean(this.photoName) || Object.keys(this.values).some(key => this.values[key] !== (this.savedValues[key] ?? ''));
        },

        setTab(tab) {
            if (this.tabs.includes(tab)) { this.activeTab = tab; }
        },

        handleTabKey(event, index) {
            const target = { ArrowRight: (index + 1) % this.tabs.length, ArrowLeft: (index + this.tabs.length - 1) % this.tabs.length, Home: 0, End: this.tabs.length - 1 }[event.key];
            if (target === undefined) { return; }
            event.preventDefault();
            this.setTab(this.tabs[target]);
            this.$nextTick(() => this.root?.querySelector(`#profile-tab-${this.activeTab}`)?.focus());
        },

        releasePreview() {
            if (this.previewUrl) { URL.revokeObjectURL(this.previewUrl); }
            this.previewUrl = '';
        },

        choosePhoto(event) {
            const photo = event.target.files?.[0];
            if (!photo) { return; }
            if (!['image/jpeg', 'image/png'].includes(photo.type) || photo.size > 2 * 1024 * 1024) {
                this.clearPhoto();
                this.photoError = 'Choose a JPG or PNG photo no larger than 2 MB.';
                return;
            }
            this.releasePreview();
            this.previewUrl = URL.createObjectURL(photo);
            this.photoName = photo.name;
            this.photoError = '';
        },

        clearPhoto() {
            this.releasePreview();
            this.photoName = '';
            this.photoError = '';
            if (this.$refs?.photo) { this.$refs.photo.value = ''; }
        },

        resetChanges() {
            this.values = { ...this.savedValues };
            this.clearPhoto();
        },

        beforeSave(event) {
            if (this.busy || this.photoError) {
                event.preventDefault();
                if (this.photoError) { this.setTab('personal'); }
                return;
            }
            const invalid = event.target.querySelector(':invalid');
            if (invalid) {
                event.preventDefault();
                this.setTab(invalid.closest('[data-profile-pane]')?.dataset.profilePane ?? 'personal');
                this.$nextTick(() => invalid.reportValidity());
                return;
            }
            this.busy = true;
        },

        destroy() {
            this.releasePreview();
        },
    };
}
