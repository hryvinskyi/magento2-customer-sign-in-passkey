/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The page as the widgets reach it.
 *
 * A page the full-page cache stored was printed with the form key of whoever's visit filled the cache. The platform's
 * page-cache script gives each visitor a key of their own in the `form_key` cookie, writes it into every form-key
 * field, and the store accepts that key for the visitor's session. A widget's post carries the cookie's key; on a
 * store without that script there is no cookie, and the form-key field of the page holds the session's key.
 *
 * A post never rejects: what came back is the answer's body, or why there is none.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { ORIGIN, Storefront } from './storefront.mjs';
import { passkeyPages } from './load-module.mjs';

const FORM_KEY_FIELD = '<form><input type="hidden" name="form_key" value="printedKey"></form>';

test('a post carries the form key of the cookie, else of the page\'s form-key field', () => {
    const { formKey } = passkeyPages();
    /** @type {[string, string, string, string][]} */
    const rows = [
        ['the cookie among others, beside a field', 'section=1; form_key=visitorKey; other=2', FORM_KEY_FIELD, 'visitorKey'],
        ['no cookie', 'section=1', FORM_KEY_FIELD, 'printedKey'],
        ['neither', '', '<p></p>', '']
    ];

    for (const [row, cookies, markup, expected] of rows) {
        const page = new Storefront(markup, {});
        for (const cookie of cookies.split('; ').filter((pair) => pair !== '')) {
            page.window.document.cookie = cookie;
        }

        assert.equal(formKey(page.pageWindow().document), expected, row);
    }
});

test('a post that did not arrive, an answer that is not JSON and a post the page ended each come back as such', async () => {
    const { fromWindow } = passkeyPages();
    const ended = new AbortController();
    ended.abort();
    /** @type {[string, (url: string, init: RequestInit) => Promise<Response>, AbortSignal, unknown][]} */
    const rows = [
        ['no answer', () => Promise.reject(new TypeError('Failed to fetch')), new AbortController().signal, {
            ok: false,
            kind: 'failed'
        }],
        ['an error page', () => Promise.resolve(new Response('<html>', { status: 500 })), new AbortController().signal, {
            ok: false,
            kind: 'failed'
        }],
        ['the page ended it', (_url, init) => Promise.reject(init.signal?.reason), ended.signal, {
            ok: false,
            kind: 'aborted'
        }]
    ];

    for (const [row, fetch, signal, expected] of rows) {
        const browser = new Storefront('<p></p>', {}).pageWindow();
        const page = fromWindow({ ...browser, fetch: fetch });

        assert.deepEqual(await page.post(ORIGIN + '/customersignin/passkey/signInOptions/', {}, signal), expected, row);
    }
});
