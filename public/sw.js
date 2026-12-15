/*
 * AfCiC service worker.
 *
 * Public pages use network-first with cached and offline fallbacks. Static
 * assets use stale-while-revalidate. Unrecognized and authenticated pages
 * bypass the worker so private responses are never stored.
 */

const CACHE_VERSION = 'v3';
const APP_CACHE_PREFIX = 'afcic-';
const PRECACHE = `${APP_CACHE_PREFIX}precache-${CACHE_VERSION}`;
const PAGES = `${APP_CACHE_PREFIX}pages-${CACHE_VERSION}`;
const STATIC = `${APP_CACHE_PREFIX}static-${CACHE_VERSION}`;

const OFFLINE_URL = '/offline.html';
const REQUIRED_PRECACHE_URLS = [
    OFFLINE_URL,
    '/images/assets/logo.png',
];
const OPTIONAL_PRECACHE_URLS = [
    '/favicon.ico',
    '/favicon-16x16.png',
    '/favicon-32x32.png',
    '/apple-touch-icon.png',
    '/android-chrome-192x192.png',
    '/android-chrome-512x512.png',
    '/android-chrome-maskable-512x512.png',
    '/frontend/css/styles.css',
    '/frontend/bootstrap/css/bootstrap.min.css',
    '/frontend/bootstrap/js/bootstrap.bundle.min.js',
];

const MAX_CACHED_PAGES = 30;
const MAX_CACHED_STATIC_ASSETS = 100;

const PUBLIC_NAVIGATION_PATHS = new Set([
    '/',
    '/about',
    '/about-us',
    '/mission',
    '/vision',
    '/programs',
    '/projects',
    '/get-involved',
    '/temporary-rescue-center',
    '/working-children-center',
    '/volunteer',
    '/afcic-italia',
    '/partner-with-us',
    '/stories',
    '/privacy-policy',
    '/terms',
    '/blogs',
    '/careers',
    '/publications',
    '/partners',
    '/our-team',
    '/donate',
    '/events',
]);

const PUBLIC_NAVIGATION_PATTERNS = [
    /^\/programs\/[^/]+$/,
    /^\/stories\/[^/]+$/,
    /^\/blogs\/[^/]+$/,
    /^\/careers\/[^/]+$/,
    /^\/events\/[^/]+$/,
];

const STATIC_PREFIXES = ['/build/', '/frontend/', '/images/'];
const STATIC_EXTENSIONS = /\.(?:css|js|mjs|json|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|eot)$/i;

self.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            const cache = await caches.open(PRECACHE);
            const requiredRequests = REQUIRED_PRECACHE_URLS.map(
                (url) => new Request(url, { cache: 'reload' }),
            );

            await cache.addAll(requiredRequests);

            await Promise.all(
                OPTIONAL_PRECACHE_URLS.map(async (url) => {
                    try {
                        await cache.add(new Request(url, { cache: 'reload' }));
                    } catch (error) {
                        console.warn(`[AfCiC SW] Optional precache failed: ${url}`, error);
                    }
                }),
            );

            await self.skipWaiting();
        })(),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const keys = await caches.keys();
            const currentCaches = new Set([PRECACHE, PAGES, STATIC]);

            await Promise.all(
                keys
                    .filter((key) => key.startsWith(APP_CACHE_PREFIX) && !currentCaches.has(key))
                    .map((key) => caches.delete(key)),
            );

            await self.clients.claim();
        })(),
    );
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        if (url.search || !isPublicNavigation(url.pathname)) {
            return;
        }

        event.respondWith(networkFirst(request));

        return;
    }

    if (isStatic(url.pathname)) {
        const refresh = refreshStaticCache(request);

        event.waitUntil(refresh.then(() => undefined));
        event.respondWith(staleWhileRevalidate(request, refresh));
    }
});

function isPublicNavigation(pathname) {
    return (
        PUBLIC_NAVIGATION_PATHS.has(pathname) ||
        PUBLIC_NAVIGATION_PATTERNS.some((pattern) => pattern.test(pathname))
    );
}

function isStatic(pathname) {
    if (pathname.startsWith('/storage/')) {
        return false;
    }

    return (
        STATIC_PREFIXES.some((prefix) => pathname.startsWith(prefix)) ||
        STATIC_EXTENSIONS.test(pathname)
    );
}

function isCacheableResponse(response, isPublicPage = false) {
    if (!response || !response.ok || response.type !== 'basic' || response.redirected) {
        return false;
    }

    const cacheControl = (response.headers.get('Cache-Control') || '').toLowerCase();
    const directives = cacheControl.split(',').map((directive) => directive.trim().split('=')[0]);
    const vary = (response.headers.get('Vary') || '')
        .split(',')
        .map((header) => header.trim().toLowerCase());

    if (directives.includes('no-store') || vary.includes('*') || vary.includes('cookie')) {
        return false;
    }

    // Laravel marks normal view responses private/no-cache by default. Only
    // the explicit public-page allowlist may cache those responses locally.
    return isPublicPage || !directives.some((directive) => ['private', 'no-cache'].includes(directive));
}

async function networkFirst(request) {
    const cache = await caches.open(PAGES);

    try {
        const response = await fetch(request);

        if (isCacheableResponse(response, true)) {
            try {
                await cache.put(request, response.clone());
                await trimCache(cache, MAX_CACHED_PAGES);
            } catch (error) {
                console.warn('[AfCiC SW] Could not cache public page.', error);
            }
        }

        return response;
    } catch (error) {
        const cached = await cache.match(request);

        if (cached) {
            return cached;
        }

        const precache = await caches.open(PRECACHE);
        const offline = await precache.match(OFFLINE_URL);

        if (offline) {
            return offline;
        }

        return new Response('You are offline.', {
            status: 503,
            headers: { 'Content-Type': 'text/plain; charset=utf-8' },
        });
    }
}

async function refreshStaticCache(request) {
    let response;

    try {
        response = await fetch(request);
    } catch (error) {
        return null;
    }

    if (!isCacheableResponse(response)) {
        return response;
    }

    const cache = await caches.open(STATIC);

    try {
        await cache.put(request, response.clone());
        await trimCache(cache, MAX_CACHED_STATIC_ASSETS);
    } catch (error) {
        console.warn('[AfCiC SW] Could not cache static asset.', error);
    }

    return response;
}

async function staleWhileRevalidate(request, refresh) {
    const cache = await caches.open(STATIC);
    const cached = await cache.match(request);

    return cached || (await refresh) || Response.error();
}

async function trimCache(cache, maxEntries) {
    const requests = await cache.keys();
    const excessRequests = requests.slice(0, Math.max(0, requests.length - maxEntries));

    await Promise.all(excessRequests.map((request) => cache.delete(request)));
}
