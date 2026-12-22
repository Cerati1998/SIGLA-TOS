/**
 * Where the photos wait on the phone until the server has them (T147): IndexedDB, which survives a reload, a change of
 * screen and closing the browser. The images are kept as bytes, not as Blobs, because Safari can lose a stored Blob.
 */
const DATABASE = 'sigla-photos';
const STORE = 'uploads';

let opening = null;

function open() {
    opening ??= new Promise((resolve, reject) => {
        const request = indexedDB.open(DATABASE, 1);

        request.onupgradeneeded = () => request.result.createObjectStore(STORE, { keyPath: 'id' });
        request.onsuccess = () => {
            request.result.onclose = () => (opening = null);
            resolve(request.result);
        };
        request.onerror = () => reject(request.error);
    }).catch((error) => {
        opening = null;

        throw error;
    });

    return opening;
}

/**
 * Run one operation and wait until the browser wrote it, not only until it was accepted.
 */
async function run(mode, operation) {
    const database = await open();

    return new Promise((resolve, reject) => {
        const transaction = database.transaction(STORE, mode);
        const request = operation(transaction.objectStore(STORE));

        transaction.oncomplete = () => resolve(request.result);
        transaction.onerror = () => reject(transaction.error);
        transaction.onabort = () => reject(transaction.error);
    });
}

export const photoStore = {
    put: (record) => run('readwrite', (store) => store.put(record)),
    get: (id) => run('readonly', (store) => store.get(id)),
    delete: (id) => run('readwrite', (store) => store.delete(id)),
    all: () => run('readonly', (store) => store.getAll()),
};
