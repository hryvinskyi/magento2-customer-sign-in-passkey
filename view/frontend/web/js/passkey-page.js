/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The page as the passkey widgets reach it, built from the page's `window` by the widget that is started: the
 * browser's passkeys, form posts to the store, the address bar, and leaving the page.
 *
 * A post is a form, as the store's form-key check reads one: the form key and the fields, URL-encoded, with the
 * session's cookies, and ended after 15 seconds or when the caller's signal is aborted. Its answer comes back as the
 * body's JSON, or as why there is none; a post never rejects.
 *
 * The form key is read when the post is made, never when the widget starts. A page the full-page cache stored was
 * printed with the form key of whoever's visit filled the cache; the platform's page-cache script gives each visitor
 * a key of their own in the `form_key` cookie, writes it into the page's form-key fields, and the store accepts it
 * for the visitor's session. Without that cookie, which a store without the full-page cache never sets, the page's
 * form-key field holds the session's own key.
 */
define([], function () {
    'use strict';

    /** How long a post may take before it is ended, in milliseconds */
    const DEADLINE = 15000;

    /** The cookie the page-cache script keeps the visitor's form key in */
    const FORM_KEY_COOKIE = 'form_key=';

    /**
     * @param {Document} document
     * @returns {string}
     */
    function formKey(document) {
        for (const pair of document.cookie.split(';')) {
            const cookie = pair.trim();
            if (cookie.indexOf(FORM_KEY_COOKIE) === 0) {
                return cookie.substring(FORM_KEY_COOKIE.length);
            }
        }
        const field = document.querySelector('input[name="form_key"]');

        return field === null ? '' : field.getAttribute('value') ?? '';
    }

    /**
     * A signal aborted by the caller's, or when the deadline passes
     *
     * Joined by hand rather than with `AbortSignal.any`, which browsers that have passkeys do not all have.
     *
     * @param {AbortSignal} signal
     * @returns {{ signal: AbortSignal, release: () => void }}
     */
    function withDeadline(signal) {
        const controller = new AbortController();
        const deadline = AbortSignal.timeout(DEADLINE);
        const abort = function () {
            controller.abort();
        };
        signal.addEventListener('abort', abort, { once: true });
        deadline.addEventListener('abort', abort, { once: true });
        if (signal.aborted) {
            abort();
        }

        return {
            signal: controller.signal,
            release: function () {
                signal.removeEventListener('abort', abort);
                deadline.removeEventListener('abort', abort);
            }
        };
    }

    /**
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PageWindow} window
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PasskeyPage}
     */
    function fromWindow(window) {
        const document = window.document;

        /**
         * @param {string} url
         * @param {Readonly<Record<string, string>>} fields
         * @param {AbortSignal} signal
         * @returns {Promise<import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Posted>}
         */
        async function post(url, fields, signal) {
            const deadline = withDeadline(signal);
            try {
                const body = new URLSearchParams(Object.assign({ form_key: formKey(document) }, fields));
                const response = await window.fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                    body: body,
                    signal: deadline.signal
                });
                /** @type {unknown} */
                const json = await response.json();

                return { ok: true, json: json };
            } catch (error) {
                return { ok: false, kind: signal.aborted ? 'aborted' : 'failed' };
            } finally {
                deadline.release();
            }
        }

        return Object.freeze({
            port: { credentials: window.navigator.credentials, PublicKeyCredential: window.PublicKeyCredential },
            document: document,
            post: post,
            navigate: function (/** @type {string} */ url) {
                window.location.assign(url);
            },
            onLeave: function (/** @type {() => void} */ listener, /** @type {AbortSignal} */ signal) {
                window.addEventListener('pagehide', listener, { signal: signal });
            },
            onReturn: function (/** @type {() => void} */ listener, /** @type {AbortSignal} */ signal) {
                window.addEventListener('pageshow', function (event) {
                    if (event.persisted === true) {
                        listener();
                    }
                }, { signal: signal });
            }
        });
    }

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PasskeyPages} */
    const passkeyPages = Object.freeze({ fromWindow: fromWindow, formKey: formKey });

    return passkeyPages;
});
