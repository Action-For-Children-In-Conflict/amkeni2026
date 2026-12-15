import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';
import vm from 'node:vm';

const origin = 'https://afcic.test';
const workerSource = await readFile(new URL('../../public/sw.js', import.meta.url), 'utf8');

class TestRequest {
    constructor(input, options = {}) {
        this.url = new URL(input, origin).href;
        this.method = options.method || 'GET';
        this.mode = options.mode || 'cors';
    }
}

class TestResponse {
    constructor(body = '', options = {}) {
        this.body = body;
        this.status = options.status ?? 200;
        this.ok = this.status >= 200 && this.status < 300;
        this.type = options.type || 'basic';
        this.redirected = options.redirected || false;
        this.headers = new Headers(options.headers);
    }

    clone() {
        return new TestResponse(this.body, {
            status: this.status,
            type: this.type,
            redirected: this.redirected,
            headers: this.headers,
        });
    }

    async text() {
        return this.body;
    }

    static error() {
        return new TestResponse('', { status: 0, type: 'error' });
    }
}

class TestCache {
    constructor(fetchImpl) {
        this.fetchImpl = fetchImpl;
        this.entries = new Map();
    }

    async add(request) {
        const response = await this.fetchImpl(request);

        if (!response.ok) {
            throw new Error(`Failed to precache ${request.url}`);
        }

        await this.put(request, response);
    }

    async addAll(requests) {
        await Promise.all(requests.map((request) => this.add(request)));
    }

    async put(request, response) {
        this.entries.delete(request.url);
        this.entries.set(request.url, response.clone());
    }

    async match(request) {
        return this.entries.get(request.url);
    }

    async keys() {
        return [...this.entries.keys()].map((url) => new TestRequest(url));
    }

    async delete(request) {
        return this.entries.delete(request.url);
    }
}

class TestCacheStorage {
    constructor(fetchImpl) {
        this.fetchImpl = fetchImpl;
        this.entries = new Map();
    }

    async open(name) {
        if (!this.entries.has(name)) {
            this.entries.set(name, new TestCache(this.fetchImpl));
        }

        return this.entries.get(name);
    }

    async keys() {
        return [...this.entries.keys()];
    }

    async delete(name) {
        return this.entries.delete(name);
    }

    async match(request) {
        for (const cache of this.entries.values()) {
            const response = await cache.match(request);

            if (response) {
                return response;
            }
        }
    }
}

function createWorker(fetchImpl = async () => new TestResponse()) {
    const listeners = new Map();
    const caches = new TestCacheStorage(fetchImpl);
    const self = {
        location: new URL(origin),
        clients: { claim: async () => {} },
        addEventListener: (type, listener) => listeners.set(type, listener),
        skipWaiting: async () => {},
    };

    vm.runInNewContext(workerSource, {
        self,
        caches,
        fetch: fetchImpl,
        Request: TestRequest,
        Response: TestResponse,
        URL,
        console,
    });

    return { caches, listeners };
}

function dispatch(listener, values = {}) {
    const pending = [];
    const event = {
        ...values,
        waitUntil: (promise) => pending.push(Promise.resolve(promise)),
        respondWith: (promise) => {
            event.response = Promise.resolve(promise);
        },
    };

    listener(event);

    return { event, pending };
}

test('only allowlisted public pages are handled by the worker', () => {
    const { listeners } = createWorker();
    const publicPage = dispatch(listeners.get('fetch'), {
        request: new TestRequest('/', { mode: 'navigate' }),
    });
    const teamDashboard = dispatch(listeners.get('fetch'), {
        request: new TestRequest('/team-a/dashboard', { mode: 'navigate' }),
    });
    const queriedPage = dispatch(listeners.get('fetch'), {
        request: new TestRequest('/blogs?search=private', { mode: 'navigate' }),
    });
    const contactForm = dispatch(listeners.get('fetch'), {
        request: new TestRequest('/contact', { mode: 'navigate' }),
    });

    assert.ok(publicPage.event.response);
    assert.equal(teamDashboard.event.response, undefined);
    assert.equal(queriedPage.event.response, undefined);
    assert.equal(contactForm.event.response, undefined);
});

test('no-store responses are not cached and static uploads bypass the worker', async () => {
    const { caches, listeners } = createWorker(async () =>
        new TestResponse('private page', { headers: { 'Cache-Control': 'private, no-store' } }),
    );
    const privateResponse = dispatch(listeners.get('fetch'), {
        request: new TestRequest('/about', { mode: 'navigate' }),
    });

    await privateResponse.event.response;

    const pageCache = await caches.open('afcic-pages-v3');
    assert.equal((await pageCache.keys()).length, 0);

    const upload = dispatch(listeners.get('fetch'), {
        request: new TestRequest('/storage/uploads/photo.jpg'),
    });
    assert.equal(upload.event.response, undefined);
});

test('allowlisted public pages cache Laravel private no-cache responses locally', async () => {
    const { caches, listeners } = createWorker(async () =>
        new TestResponse('public page', { headers: { 'Cache-Control': 'no-cache, private' } }),
    );
    const page = dispatch(listeners.get('fetch'), {
        request: new TestRequest('/about', { mode: 'navigate' }),
    });

    await page.event.response;

    const pageCache = await caches.open('afcic-pages-v3');
    assert.equal((await pageCache.keys()).length, 1);
});

test('activation removes only old AfCiC caches', async () => {
    const { caches, listeners } = createWorker();
    await caches.open('afcic-runtime-v1');
    await caches.open('another-app-cache');

    const activation = dispatch(listeners.get('activate'));
    await Promise.all(activation.pending);

    assert.deepEqual(await caches.keys(), ['another-app-cache']);
});

test('install fails if the offline shell cannot be precached', async () => {
    const { listeners } = createWorker(async (request) => {
        if (request.url.endsWith('/offline.html')) {
            return new TestResponse('', { status: 404 });
        }

        return new TestResponse();
    });
    const installation = dispatch(listeners.get('install'));

    await assert.rejects(installation.pending[0], /Failed to precache/);
});

test('public navigation serves its cached page before the offline shell', async () => {
    const { caches, listeners } = createWorker(async () => {
        throw new Error('Network unavailable');
    });
    const pageCache = await caches.open('afcic-pages-v3');
    await pageCache.put(new TestRequest('/about'), new TestResponse('cached page'));
    const offlineCache = await caches.open('afcic-precache-v3');
    await offlineCache.put(new TestRequest('/offline.html'), new TestResponse('offline shell'));

    const navigation = dispatch(listeners.get('fetch'), {
        request: new TestRequest('/about', { mode: 'navigate' }),
    });
    const response = await navigation.event.response;

    assert.equal(await response.text(), 'cached page');
});

test('static asset cache stays within its entry limit', async () => {
    const { caches, listeners } = createWorker();

    for (let index = 0; index <= 100; index += 1) {
        const request = dispatch(listeners.get('fetch'), {
            request: new TestRequest(`/frontend/${index}.css`),
        });

        await request.event.response;
        await Promise.all(request.pending);
    }

    const staticCache = await caches.open('afcic-static-v3');
    const cachedUrls = (await staticCache.keys()).map((request) => request.url);

    assert.equal(cachedUrls.length, 100);
    assert.equal(cachedUrls.includes(`${origin}/frontend/0.css`), false);
    assert.equal(cachedUrls.includes(`${origin}/frontend/100.css`), true);
});
