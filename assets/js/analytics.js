(function () {
    'use strict';

    if (window.__tdmAnalytics) return;

    var CONFIG = window.__tdmAnalyticsConfig || {};
    var ENDPOINT = CONFIG.endpoint || '/analytics/collect';
    var REQUIRE_CONSENT = CONFIG.requireConsent === true;
    var QUEUE_KEY = 'tdm-an-queue';
    var DEDUPE_KEY = 'tdm-an-seen';
    var MAX_QUEUE = 60;
    var SCROLL_STEPS = [25, 50, 75, 90, 100];
    var seen = {};
    var queue = [];
    var pageEnteredAt = Date.now();
    var scrollFired = {};
    var lastPath = null;
    var sending = false;

    function readStore(key, fallback) {
        try {
            var raw = localStorage.getItem(key);
            return raw ? JSON.parse(raw) : fallback;
        } catch (e) {
            return fallback;
        }
    }

    function writeStore(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
        } catch (e) {}
    }

    function consentOk() {
        if (!REQUIRE_CONSENT) return true;
        try {
            return localStorage.getItem('tdm-cookie-consent') === 'all';
        } catch (e) {
            return false;
        }
    }

    function newId() {
        var s = '';
        var chars = 'abcdef0123456789';
        for (var i = 0; i < 24; i++) s += chars.charAt(Math.floor(Math.random() * chars.length));
        return s;
    }

    function utmParams() {
        var out = {};
        try {
            var q = new URLSearchParams(window.location.search);
            ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'].forEach(function (k) {
                var v = q.get(k);
                if (v) {
                    out[k] = v;
                    try {
                        document.cookie = 'tdm_' + k + '=' + encodeURIComponent(v) + ';path=/;max-age=2592000;SameSite=Lax';
                    } catch (e) {}
                }
            });
        } catch (e) {}
        return out;
    }

    function basePayload(type) {
        return { type: type, path: location.pathname + location.search, title: document.title, referrer: document.referrer || '' };
    }

    function flush() {
        if (sending || queue.length === 0) return;
        if (!consentOk()) {
            queue = [];
            writeStore(QUEUE_KEY, queue);
            return;
        }

        var batch = queue.splice(0, 25);
        sending = true;
        var payload = JSON.stringify({ type: 'events', events: batch });

        fetch(ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: payload,
            credentials: 'same-origin',
            keepalive: true
        }).then(function (res) {
            sending = false;
            if (!res.ok) {
                queue = batch.concat(queue).slice(-MAX_QUEUE);
            }
            writeStore(QUEUE_KEY, queue);
            if (queue.length > 0) setTimeout(flush, 2500);
        }).catch(function () {
            sending = false;
            queue = batch.concat(queue).slice(-MAX_QUEUE);
            writeStore(QUEUE_KEY, queue);
        });
    }

    function track(name, params, extra) {
        if (!name || !/^[a-z0-9_]{1,80}$/.test(name)) return false;
        if (!consentOk()) return false;

        var seenList = readStore(DEDUPE_KEY, []);
        var now = Date.now();
        seenList = seenList.filter(function (entry) { return now - entry.t < 3000; });

        var fingerprint = name + '|' + (location.pathname) + '|' + JSON.stringify(params || {});
        for (var i = 0; i < seenList.length; i++) {
            if (seenList[i].f === fingerprint) return false;
        }
        seenList.push({ f: fingerprint, t: now });
        writeStore(DEDUPE_KEY, seenList.slice(-40));

        var event = {
            id: newId(),
            name: name,
            path: location.pathname + location.search,
            title: document.title,
            category: (extra && extra.category) || null,
            target: (extra && extra.target) || null,
            value: (extra && extra.value) || null,
            position: (extra && extra.position) || null,
            params: params || {}
        };

        queue.push(event);
        if (queue.length > MAX_QUEUE) queue = queue.slice(-MAX_QUEUE);
        writeStore(QUEUE_KEY, queue);

        if (navigator.onLine === false) return true;
        setTimeout(flush, 150);
        return true;
    }

    function sendPageview() {
        if (!consentOk()) return;
        var body = basePayload('pageview');
        var utm = utmParams();
        for (var k in utm) body[k] = utm[k];
        body.screen_width = window.screen ? window.screen.width : 0;
        body.screen_height = window.screen ? window.screen.height : 0;

        fetch(ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
            credentials: 'same-origin',
            keepalive: true
        }).catch(function () {});
    }

    function sendEngagement() {
        if (!consentOk()) return;
        var seconds = Math.round((Date.now() - pageEnteredAt) / 1000);
        if (seconds < 1) return;
        var maxScroll = 0;
        for (var k in scrollFired) maxScroll = Math.max(maxScroll, parseInt(k, 10));
        var body = { type: 'engagement', seconds: seconds, scroll: maxScroll, path: location.pathname + location.search };

        if (navigator.sendBeacon) {
            try {
                navigator.sendBeacon(ENDPOINT, new Blob([JSON.stringify(body)], { type: 'application/json' }));
                return;
            } catch (e) {}
        }
        fetch(ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
            credentials: 'same-origin',
            keepalive: true
        }).catch(function () {});
    }

    function onScroll() {
        var doc = document.documentElement;
        var height = doc.scrollHeight - window.innerHeight;
        if (height <= 0) return;
        var pct = Math.min(100, Math.round((window.scrollY / height) * 100));
        SCROLL_STEPS.forEach(function (step) {
            if (pct >= step && !scrollFired[step]) {
                scrollFired[step] = true;
                track('scroll_depth', { percent: step }, { category: 'engagement', position: step });
            }
        });
    }

    function onOutboundClick(e) {
        var link = e.target.closest ? e.target.closest('a[href]') : null;
        if (!link) return;
        var href = link.getAttribute('href');
        if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;

        var isExternal = /^https?:\/\//i.test(href) && link.hostname && link.hostname !== location.hostname;
        var isDownload = /\.(pdf|zip|docx?|xlsx?|pptx?|csv|txt|mp3|mp4|avi|mov|rar|7z)$/i.test(href);

        if (isDownload) {
            track('file_download', { file: href.split('/').pop() }, { category: 'engagement', target: href });
            return;
        }

        if (isExternal) {
            track('outbound_click', { host: link.hostname }, { category: 'engagement', target: href });
        }
    }

    function onSubmit(e) {
        var form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        var action = form.getAttribute('action') || location.pathname;
        if (/analytics/i.test(action)) return;
        var name = form.getAttribute('data-analytics-form') || form.getAttribute('id') || form.getAttribute('name') || action;
        track('form_submit', { form: String(name).slice(0, 60) }, { category: 'conversion' });
    }

    function observeSearch() {
        var params = new URLSearchParams(location.search);
        var q = params.get('q');
        if (q && /^\/search/.test(location.pathname)) {
            track('search', { query: q.slice(0, 100) }, { category: 'search' });
        }
    }

    function pageInit() {
        if (lastPath === location.pathname + location.search) return;
        lastPath = location.pathname + location.search;
        pageEnteredAt = Date.now();
        scrollFired = {};
        sendPageview();
        observeSearch();
    }

    var pushState = history.pushState;
    history.pushState = function () {
        var result = pushState.apply(history, arguments);
        setTimeout(pageInit, 40);
        return result;
    };
    var replaceState = history.replaceState;
    history.replaceState = function () {
        var result = replaceState.apply(history, arguments);
        setTimeout(pageInit, 40);
        return result;
    };
    window.addEventListener('popstate', function () { setTimeout(pageInit, 40); });

    var sawQueue = readStore(QUEUE_KEY, []);
    if (Array.isArray(sawQueue) && sawQueue.length) {
        queue = sawQueue;
        setTimeout(flush, 800);
    }

    window.addEventListener('online', flush);
    window.addEventListener('scroll', function () {
        if (window.__tdmScrollRaf) return;
        window.__tdmScrollRaf = requestAnimationFrame(function () {
            window.__tdmScrollRaf = null;
            onScroll();
        });
    }, { passive: true });

    document.addEventListener('click', onOutboundClick, true);
    document.addEventListener('submit', onSubmit, true);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            sendEngagement();
            flush();
        }
    });
    window.addEventListener('pagehide', function () {
        sendEngagement();
        flush();
    });

    window.__tdmAnalytics = {
        track: track,
        flush: flush,
        pageview: function () { pageInit(); },
        page: function () { return { path: location.pathname, title: document.title }; }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pageInit);
    } else {
        pageInit();
    }
})();
