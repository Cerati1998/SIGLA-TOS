/**
 * The photos of a screen with steps, shared by the inspection (H18) and the checkpoint (H34). Each photo is taken with
 * the camera of the phone and handed to the photo queue (`photo-queue.js`), which keeps it in the phone and uploads it
 * in the background with the date, the time and the container printed on it, so the inspector goes on at once (T147).
 * The screen spreads it into its own `Alpine.data()`, calls `showPhotosWhenSaved()` in its `init()`, has an
 * `x-ref="camera"` file input, and its component has `showUploadedPhotos()`. `target` tells where the photo of a step goes:
 * `{ url, fields, label }`.
 */
const REFRESH_MS = 1500;

window.photoUploads = ({ container, group, target }) => ({
    container,
    group,
    capturing: null,
    refreshTimer: null,
    onPhotoSaved: null,
    refreshing: null,

    pendingOf(stepId) {
        return this.$store.photoQueue.of(this.group, stepId ?? 'extra');
    },

    label(item) {
        return {
            preparing: 'Preparando…',
            queued: 'En cola',
            uploading: item.progress < 100 ? `Subiendo ${item.progress} %` : 'Guardando…',
            saved: 'Subida',
            rejected: 'No se guardó · Ver',
        }[item.status];
    },

    takePhoto(stepId, replacedPhotoId = null) {
        this.capturing = { stepId, replacedPhotoId };
        this.$refs.camera.click();
    },

    watermark() {
        const now = new Date();
        const pad = (value) => String(value).padStart(2, '0');

        return `${pad(now.getDate())}/${pad(now.getMonth() + 1)}/${now.getFullYear()} ${pad(now.getHours())}:${pad(now.getMinutes())} · ${this.container}`;
    },

    async captured(event) {
        const file = event.target.files[0];
        const capturing = this.capturing;

        event.target.value = '';
        this.capturing = null;

        if (! file || capturing === null) {
            return;
        }

        const { url, fields, label } = target(capturing.stepId);

        try {
            await this.$store.photoQueue.add(file, {
                group: this.group,
                slot: capturing.stepId ?? 'extra',
                label: `${this.container} · ${label}`,
                url,
                fields: { ...fields, replaced_photo_id: capturing.replacedPhotoId },
                watermark: this.watermark(),
            });
        } catch {
            this.$dispatch('toast', { icon: 'error', title: 'No se tomó la foto', text: 'El teléfono no pudo leerla. Tómala otra vez.' });
        }
    },

    showPhotosWhenSaved() {
        this.onPhotoSaved = () => {
            this.refreshTimer ??= setTimeout(() => this.showSavedPhotos(), REFRESH_MS);
        };
        this.$wire.$interceptMessage('showUploadedPhotos', ({ message }) => {
            this.refreshing = message;
        });
        this.$store.photoQueue.watch(this.group, this.onPhotoSaved);
    },

    /**
     * Ask the server once for all the photos saved in a short while, and take them out of the ones on their way. If it
     * does not answer, they stay as «Subida» until the next one is saved.
     */
    async showSavedPhotos() {
        const saved = this.$store.photoQueue.mine.filter((item) => item.group === this.group && item.status === 'saved');

        try {
            await this.$wire.showUploadedPhotos();
            saved.forEach((item) => this.$store.photoQueue.forget(item));
        } catch {
            return;
        } finally {
            this.refreshTimer = null;
            this.refreshing = null;
        }

        if (this.$store.photoQueue.mine.some((item) => item.group === this.group && item.status === 'saved')) {
            this.onPhotoSaved();
        }
    },

    /**
     * Leaving the screen drops the answer on its way, which would be drawn on a screen that is gone.
     */
    destroy() {
        clearTimeout(this.refreshTimer);
        this.refreshing?.cancel();
        this.$store.photoQueue.unwatch(this.group, this.onPhotoSaved);
    },
});
