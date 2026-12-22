import { photoStore } from './photo-store';

/**
 * The queue that uploads the photos of the inspections (H18) and the checkpoints (H34) in the background (T147), so the
 * inspector takes a photo and goes on without waiting for it. It lives in `Alpine.store('photoQueue')`, not in a screen:
 * it goes on in any screen of SIGLA, and after a reload it takes up again what `photoStore` kept.
 *
 * A photo goes through `preparing` (compressed with `window.preparePhoto`), `queued`, `uploading` and `saved`. When it
 * cannot be sent it goes back to `queued` and is tried again by itself; only an answer that a retry will not change
 * leaves it as `rejected`, with its reason. The server saves each `id` once, so sending it twice is harmless.
 *
 * `group` is the unit of the photo (`certification-5`, `checkpoint-3`) and `slot` its place on the screen.
 */
const MAX_PARALLEL = 2;
const SLOW_ANSWER_MS = 3000;
const STALLED_MS = 45000;
const ANSWER_MS = 100000;
const RETRY_SECONDS = [2, 5, 10, 20, 30, 60];
const INTERNAL_NAVIGATION_MS = 3000;

/** The records with the bytes of the photos that could not be kept in the phone, by id. */
const unkept = new Map();

const wait = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));

/**
 * `crypto.randomUUID` only exists over HTTPS, and the local site has none.
 */
function uuid() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');

    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

const jpeg = (bytes) => new Blob([bytes], { type: 'image/jpeg' });

const toast = (icon, title, text) => window.dispatchEvent(new CustomEvent('toast', { detail: { icon, title, text } }));

/**
 * Who is signed in and the token of the session, which the layout writes in each screen.
 */
function session() {
    const { userId, token } = document.querySelector('[data-photo-queue]')?.dataset ?? {};

    return { userId: userId ? Number(userId) : null, token };
}

/**
 * Let only one tab send a photo at a time, when the browser can.
 */
function alone(id, callback) {
    if (! navigator.locks) {
        return callback();
    }

    return navigator.locks.request(`sigla-photo-${id}`, { ifAvailable: true }, (lock) => (lock === null ? { status: 'busy' } : callback()));
}

/**
 * Send a photo and tell how it went, without ever waiting forever: it is given up when no byte moves for a while or
 * when the server does not answer.
 */
function send(record, token, onProgress) {
    return new Promise((resolve) => {
        const request = new XMLHttpRequest();
        const form = new FormData();
        let timer = null;
        let sentAt = Date.now();
        const giveUpAfter = (milliseconds) => {
            clearTimeout(timer);
            timer = setTimeout(() => request.abort(), milliseconds);
        };
        const finish = (result) => {
            clearTimeout(timer);
            resolve(result);
        };

        form.append('upload_id', record.id);
        form.append('photo', jpeg(record.photo), 'foto.jpg');
        form.append('thumbnail', jpeg(record.thumbnail), 'miniatura.jpg');
        form.append('age', Math.max(0, Math.round((Date.now() - record.takenAt) / 1000)));
        Object.entries(record.fields).filter(([, value]) => value !== null).forEach(([name, value]) => form.append(name, value));

        request.open('POST', record.url);
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        request.setRequestHeader('X-CSRF-TOKEN', token);
        request.upload.onprogress = ({ loaded, total }) => {
            giveUpAfter(STALLED_MS);
            onProgress(Math.floor((loaded * 100) / total));
        };
        request.upload.onload = () => {
            sentAt = Date.now();
            giveUpAfter(ANSWER_MS);
        };
        request.onload = () => {
            let message = null;

            try {
                message = JSON.parse(request.responseText).message ?? null;
            } catch {
                // Not JSON: an error page of the server, or a redirect.
            }

            finish({
                status: request.status,
                message,
                isJson: request.getResponseHeader('Content-Type')?.includes('json') ?? false,
                answeredIn: Date.now() - sentAt,
                retryAfter: Number(request.getResponseHeader('Retry-After')) || 0,
            });
        };
        request.onerror = () => finish({ status: 0 });
        request.onabort = () => finish({ status: 0 });

        giveUpAfter(STALLED_MS);
        request.send(form);
    });
}

const queue = {
    items: [],
    online: navigator.onLine,
    signedOut: false,
    active: 0,
    parallel: MAX_PARALLEL,
    fastAnswers: 0,
    failures: 0,
    pausedUntil: 0,
    timer: null,
    preparation: Promise.resolve(),
    screens: {},
    savedGroups: {},

    init() {
        window.addEventListener('online', () => this.wake());
        window.addEventListener('offline', () => (this.online = false));
        window.addEventListener('pageshow', () => this.load());
        document.addEventListener('livewire:navigated', () => this.load());
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                this.load();
            }
        });
        this.warnBeforeClosing();
        this.load();
    },

    // What the screens read ------------------------------------------------------------------------------------------

    get mine() {
        const { userId } = session();

        return this.items.filter((item) => item.userId === userId);
    },

    get waiting() {
        return this.mine.filter((item) => ! ['saved', 'rejected'].includes(item.status));
    },

    get rejected() {
        return this.mine.filter((item) => item.status === 'rejected');
    },

    of(group, slot) {
        return this.mine.filter((item) => item.group === group && item.slot === slot);
    },

    get notice() {
        const photos = (count) => (count === 1 ? '1 foto' : `${count} fotos`);

        if (this.waiting.length > 0) {
            if (this.signedOut) {
                return `Vuelve a entrar para subir ${photos(this.waiting.length)}`;
            }

            return this.online ? `${this.waiting.length === 1 ? 'Falta' : 'Faltan'} subir ${photos(this.waiting.length)}` : `Sin conexión · ${photos(this.waiting.length)} en espera`;
        }

        return this.rejected.length > 0 ? `${photos(this.rejected.length)} sin guardar` : '';
    },

    /**
     * Whether a unit can be closed from this phone: not while it still has photos of it (T147). It tells the user why.
     */
    readyToClose(group) {
        const count = this.waiting.filter((item) => item.group === group).length;

        if (count > 0) {
            toast('warning', 'Todavía suben fotos', `${count === 1 ? 'Falta 1 foto' : `Faltan ${count} fotos`} de esta unidad. Espera a que terminen y ciérrala.`);
        }

        return count === 0;
    },

    // Taking photos -------------------------------------------------------------------------------------------------

    /**
     * Keep a photo just taken in the phone, before anything else, and leave it on its way.
     */
    async add(file, { group, slot, label, url, fields, watermark }) {
        const record = {
            id: uuid(), userId: session().userId, group, slot, label, url, fields, watermark,
            takenAt: Date.now(), original: await file.arrayBuffer(), photo: null, thumbnail: null, reason: null,
        };

        this.track(record, URL.createObjectURL(file));
        await this.keep(record);
        navigator.storage?.persist?.().catch(() => {});
        this.prepare(record.id);
    },

    async keep(record) {
        try {
            await photoStore.put(record);
            unkept.delete(record.id);
        } catch {
            if (! unkept.has(record.id)) {
                toast('warning', 'Sin espacio en el teléfono', 'La foto va a subir, pero no cierres SIGLA hasta que termine. Libera espacio.');
            }

            unkept.set(record.id, record);
        }
    },

    async read(id) {
        return unkept.get(id) ?? (await photoStore.get(id));
    },

    track(record, preview = null) {
        this.items.push({
            id: record.id, userId: record.userId, group: record.group, slot: record.slot, label: record.label, takenAt: record.takenAt,
            status: record.reason !== null ? 'rejected' : record.photo === null ? 'preparing' : 'queued',
            reason: record.reason, progress: 0, url: preview ?? (record.thumbnail === null ? null : URL.createObjectURL(jpeg(record.thumbnail))),
        });
    },

    find(id) {
        return this.items.find((item) => item.id === id);
    },

    /**
     * Compress the photos one by one, because each one takes a lot of memory, and leave the original out of the phone.
     */
    prepare(id) {
        this.preparation = this.preparation.then(async () => {
            const record = await this.read(id).catch(() => null);
            const item = this.find(id);

            if (! record || ! item) {
                return;
            }

            try {
                if (record.photo === null) {
                    const { photo, thumbnail } = await window.preparePhoto(jpeg(record.original), { watermark: record.watermark });

                    Object.assign(record, { photo: await photo.arrayBuffer(), thumbnail: await thumbnail.arrayBuffer(), original: null });
                    await this.keep(record);
                }
            } catch {
                await this.reject(item, 'El teléfono no pudo preparar la foto. Tómala otra vez.');

                return;
            }

            this.show(item, URL.createObjectURL(jpeg(record.thumbnail)));
            item.status = 'queued';
            this.pump();
        });
    },

    show(item, url) {
        if (item.url !== null) {
            URL.revokeObjectURL(item.url);
        }

        item.url = url;
    },

    // Uploading -----------------------------------------------------------------------------------------------------

    /**
     * Take up the photos the phone kept: at the start, on each screen, and when SIGLA is shown again. After a
     * reload, the ones that were rejected are tried once more, in case the unit was reopened.
     */
    async load() {
        const { userId } = session();
        const records = await photoStore.all().catch(() => null);

        if (records !== null) {
            const kept = new Set(records.map((record) => record.id));

            // Another tab of SIGLA already uploaded them.
            this.items.filter((item) => ['queued', 'rejected'].includes(item.status) && ! kept.has(item.id) && ! unkept.has(item.id)).forEach((item) => this.forget(item));

            records.filter((record) => record.userId === userId && ! this.find(record.id)).sort((a, b) => a.takenAt - b.takenAt).forEach((record) => {
                record.reason = null;
                this.track(record);

                if (record.photo === null) {
                    this.prepare(record.id);
                }
            });
        }

        this.wake();
    },

    wake() {
        this.online = navigator.onLine;
        this.signedOut = false;
        this.failures = 0;
        this.pausedUntil = 0;
        this.pump();
    },

    pump() {
        const { userId, token } = session();

        clearTimeout(this.timer);

        if (userId === null || this.signedOut) {
            return;
        }

        const pause = this.pausedUntil - Date.now();

        if (pause > 0) {
            this.timer = setTimeout(() => this.pump(), pause);

            return;
        }

        while (this.active < this.parallel) {
            const item = this.items.find((candidate) => candidate.status === 'queued' && candidate.userId === userId);

            if (! item) {
                return;
            }

            this.active++;
            item.status = 'uploading';
            item.progress = 0;
            this.upload(item, token).catch(() => this.backToQueue(item)).finally(() => {
                this.active--;
                this.pump();
            });
        }
    },

    async upload(item, token) {
        const result = await alone(item.id, async () => {
            const record = await this.read(item.id);

            return record ? send(record, token, (progress) => (item.progress = progress)) : { status: 'gone' };
        });

        if (result.status === 'gone') {
            this.forget(item);
        } else if (result.status === 'busy') {
            await wait(2000);
            item.status = 'queued';
        } else if (result.status === 200 && result.isJson) {
            await this.finish(item, result);
        } else if ([401, 419].includes(result.status) || (result.status === 200 && ! result.isJson)) {
            item.status = 'queued';
            this.signedOut = true;
        } else if ([403, 404, 409, 413, 422].includes(result.status)) {
            await this.reject(item, this.reasonOf(result));
        } else {
            this.backToQueue(item, result.retryAfter);
        }
    },

    reasonOf({ status, message }) {
        return {
            403: 'Tu usuario ya no tiene permiso para subir esta foto.',
            404: 'No se encontró la unidad o la sección en tu sucursal.',
            413: 'La foto pesa demasiado. Tómala otra vez.',
        }[status] ?? message ?? 'El servidor no aceptó la foto.';
    },

    /**
     * Take the photo out of the phone, which is done only now that the server has it.
     */
    async finish(item, { answeredIn }) {
        this.failures = 0;
        this.online = true;
        this.adapt(answeredIn < SLOW_ANSWER_MS);

        // Leave the server free for the other screens as long as it took to answer.
        if (answeredIn >= SLOW_ANSWER_MS) {
            this.pausedUntil = Date.now() + answeredIn;
        }

        unkept.delete(item.id);
        await photoStore.delete(item.id).catch(() => {});

        item.status = 'saved';
        this.savedGroups[item.group] = true;

        if (this.screens[item.group]) {
            this.screens[item.group]();
        } else {
            this.forget(item);
        }
    },

    /**
     * Send one at a time while the server is slow or full, and go back to two after several quick answers.
     */
    adapt(isQuick) {
        this.fastAnswers = isQuick ? this.fastAnswers + 1 : 0;

        if (! isQuick) {
            this.parallel = 1;
        } else if (this.fastAnswers >= 5) {
            this.parallel = MAX_PARALLEL;
        }
    },

    /**
     * Leave the photo for later, behind the others, and wait a little longer after each failure in a row. The wait is
     * not the same in every phone, so they do not all come back at once.
     */
    backToQueue(item, retryAfter = 0) {
        const seconds = Math.max(retryAfter, RETRY_SECONDS[Math.min(this.failures, RETRY_SECONDS.length - 1)]);

        this.adapt(false);
        this.failures++;
        this.pausedUntil = Date.now() + seconds * 1000 * (1 + Math.random() / 2);
        item.status = 'queued';
        this.items = [...this.items.filter((other) => other.id !== item.id), item];
    },

    async reject(item, reason) {
        const record = await this.read(item.id).catch(() => null);

        if (record) {
            await this.keep({ ...record, reason });
        }

        item.status = 'rejected';
        item.reason = reason;

        if (record?.reason !== reason) {
            toast('error', 'Una foto no se guardó', `${item.label}: ${reason}`);
        }
    },

    forget(item) {
        this.show(item, null);
        this.items = this.items.filter((other) => other.id !== item.id);
    },

    discard(items) {
        items.forEach((item) => {
            unkept.delete(item.id);
            photoStore.delete(item.id).catch(() => {});
            this.forget(item);
        });
    },

    /**
     * A tap on a photo that is waiting tries it now; on a rejected one, or on the notice, tells why and offers to
     * take it out.
     */
    touch(item) {
        if (item.status === 'rejected') {
            this.explain([item]);
        } else {
            this.wake();
        }
    },

    touchNotice() {
        if (this.waiting.length > 0) {
            this.wake();
        } else {
            this.explain(this.rejected);
        }
    },

    explain(items) {
        const reasons = [...new Set(items.map((item) => `${item.label}: ${item.reason}`))].join(' · ');

        window.confirmAction(items.length === 1 ? 'Esta foto no se guardó' : `${items.length} fotos no se guardaron`, reasons, () => this.discard(items), items.length === 1 ? 'Quitar la foto' : 'Quitar las fotos');
    },

    // The screens that show the photos --------------------------------------------------------------------------------

    /**
     * Tell the screen of a unit when one of its photos was saved, also if it was while the screen was being opened.
     */
    watch(group, onSaved) {
        this.screens[group] = onSaved;

        if (this.savedGroups[group]) {
            onSaved();
        }
    },

    unwatch(group, onSaved) {
        if (this.screens[group] === onSaved) {
            delete this.screens[group];
            this.items.filter((item) => item.group === group && item.status === 'saved').forEach((item) => this.forget(item));
        }
    },

    /**
     * Warn when the tab is closed or reloaded with photos on their way; never when moving inside SIGLA.
     */
    warnBeforeClosing() {
        let movedAt = 0;
        const moving = (event) => {
            if (event.type === 'submit' || event.target.closest?.('a[href]')) {
                movedAt = Date.now();
            }
        };

        document.addEventListener('click', moving, true);
        document.addEventListener('submit', moving, true);
        window.addEventListener('beforeunload', (event) => {
            if (this.waiting.length > 0 && Date.now() - movedAt > INTERNAL_NAVIGATION_MS) {
                event.preventDefault();
            }
        });
    },
};

document.addEventListener('alpine:init', () => window.Alpine.store('photoQueue', queue));
