/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The passkey endpoints answer `{ok: true, options}` or `{ok: true, redirectUrl}` when a step goes through, and
 * `{ok: false, message?, redirectUrl?}` when they refuse. Anything else is an answer no endpoint gives, and a widget
 * acts on none of it.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { passkeyEndpoints } from './load-module.mjs';

const LOGIN = 'https://shop.example/customer/account/login/';
const UNREADABLE = { ok: false, kind: 'unreadable' };

test('an options answer hands over the options, and one without them is unreadable', () => {
    const { readOptions } = passkeyEndpoints();

    assert.deepEqual(
        readOptions({ ok: true, options: { challenge: 'aGVsbG8' } }),
        { ok: true, options: { challenge: 'aGVsbG8' } }
    );
    assert.deepEqual(readOptions({ ok: true }), UNREADABLE);
});

test('a step that went through names the web page the visitor goes on at', () => {
    const { readStep } = passkeyEndpoints();
    /** @type {[unknown, unknown, string][]} */
    const rows = [
        [{ ok: true, redirectUrl: 'https://shop.example/customer/account/' }, {
            ok: true,
            redirectUrl: 'https://shop.example/customer/account/'
        }, 'a web address'],
        [{ ok: true }, UNREADABLE, 'no address'],
        [{ ok: true, redirectUrl: 'javascript:alert(1)' }, UNREADABLE, 'an address that is not a web page']
    ];

    for (const [json, expected, row] of rows) {
        assert.deepEqual(readStep(json), expected, row);
    }
});

test('a refusal carries the sentence and the page the endpoint gave, and one that gives neither is unreadable', () => {
    const { readStep } = passkeyEndpoints();
    /** @type {[unknown, unknown, string][]} */
    const rows = [
        [
            { ok: false, message: 'The passkey could not be verified.' },
            { ok: false, kind: 'refused', message: 'The passkey could not be verified.', redirectUrl: null },
            'a sentence alone'
        ],
        [
            { ok: false, redirectUrl: LOGIN },
            { ok: false, kind: 'refused', message: null, redirectUrl: LOGIN },
            'a page alone, as for a change that needs a new sign-in'
        ],
        [
            { ok: false, message: 'Your sign-in has ended. Sign in again.', redirectUrl: LOGIN },
            { ok: false, kind: 'refused', message: 'Your sign-in has ended. Sign in again.', redirectUrl: LOGIN },
            'both'
        ],
        [{ ok: false }, UNREADABLE, 'neither'],
        [{ ok: false, message: 404 }, UNREADABLE, 'a sentence that is not a text']
    ];

    for (const [json, expected, row] of rows) {
        assert.deepEqual(readStep(json), expected, row);
    }
});

test('an answer that is not an object with ok true or false is unreadable', () => {
    const { readOptions } = passkeyEndpoints();

    assert.deepEqual(readOptions('<html>'), UNREADABLE, 'not an object');
    assert.deepEqual(readOptions({ ok: 'true', options: {} }), UNREADABLE, 'ok is not true or false');
});
