/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * One passkey ceremony: the options endpoint is asked, the browser is handed the options, and its credential is
 * posted to the step endpoint as a JSON text. How it ends is one of three: the visitor goes on at a page, a sentence
 * is shown (the store's own when it gave one, else the widget's), or nothing is shown because the person or the page
 * ended it. A ceremony never rejects.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { passkeyCeremony } from './load-module.mjs';

const OPTIONS_URL = 'https://shop.example/customersignin/passkey/registerOptions/';
const STEP_URL = 'https://shop.example/customersignin/passkey/register/';
const LOGIN = 'https://shop.example/customer/account/login/';
const WORDING = Object.freeze({
    failed: 'The passkey could not be used. Try again or sign in another way.',
    unsupported: 'This browser cannot use passkeys.',
    alreadyRegistered: 'This passkey is already registered.'
});
const CREDENTIAL = Object.freeze({ id: 'CQgH', response: Object.freeze({ attestationObject: 'o2NmbXRkbm9uZQ' }) });

/** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Posted} */
const OPTIONS = Object.freeze({ ok: true, json: Object.freeze({ ok: true, options: Object.freeze({ challenge: 'aGVsbG8' }) }) });

/**
 * A store whose endpoints answer what the test tells them, and which notes each post
 */
class FakeStore {
    /**
     * @param {Record<string, import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Posted>} answers
     */
    constructor(answers) {
        this.answers = answers;
        /** @type {{ url: string, fields: Readonly<Record<string, string>>, signal: AbortSignal }[]} */
        this.posts = [];
    }

    /**
     * @param {string} url
     * @param {Readonly<Record<string, string>>} fields
     * @param {AbortSignal} signal
     * @returns {Promise<import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Posted>}
     */
    post(url, fields, signal) {
        this.posts.push({ url: url, fields: fields, signal: signal });
        const answer = this.answers[url];

        return answer === undefined ? Promise.reject(new Error('The test expected no post to ' + url)) : Promise.resolve(answer);
    }
}

/**
 * @param {(options: unknown, signal: AbortSignal) => Promise<import('Hryvinskyi_WebAuthn/js/webauthn-client').CeremonyResult<unknown>>} ceremony
 * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').CeremonyPlan}
 */
function plan(ceremony) {
    return { optionsUrl: OPTIONS_URL, stepUrl: STEP_URL, fields: { label: 'Laptop' }, wording: WORDING, ceremony: ceremony };
}

test('the browser is handed the endpoint\'s options, and its credential is posted as a JSON text beside the plan\'s fields', async () => {
    const { run } = passkeyCeremony();
    const store = new FakeStore({
        [OPTIONS_URL]: OPTIONS,
        [STEP_URL]: { ok: true, json: { ok: true, redirectUrl: 'https://shop.example/customersignin/security/' } }
    });
    /** @type {unknown[]} */
    const handed = [];

    const outcome = await run(store, plan((options) => {
        handed.push(options);
        return Promise.resolve({ ok: true, value: CREDENTIAL });
    }), new AbortController().signal);

    assert.deepEqual(handed, [{ challenge: 'aGVsbG8' }]);
    assert.deepEqual(store.posts.map((post) => [post.url, post.fields]), [
        [OPTIONS_URL, {}],
        [STEP_URL, { credential: JSON.stringify(CREDENTIAL), label: 'Laptop' }]
    ]);
    assert.deepEqual(outcome, { kind: 'navigate', url: 'https://shop.example/customersignin/security/', message: null });
});

test('a ceremony the browser ended shows the widget\'s sentence for its kind, or nothing, and posts no credential', async () => {
    const { run } = passkeyCeremony();
    /** @type {[import('Hryvinskyi_WebAuthn/js/webauthn-client').FailureKind, unknown][]} */
    const rows = [
        ['cancelled', { kind: 'silent' }],
        ['aborted', { kind: 'silent' }],
        ['already_registered', { kind: 'show', message: WORDING.alreadyRegistered }],
        ['unsupported', { kind: 'show', message: WORDING.unsupported }],
        ['insecure', { kind: 'show', message: WORDING.failed }],
        ['failed', { kind: 'show', message: WORDING.failed }]
    ];

    for (const [kind, expected] of rows) {
        const store = new FakeStore({ [OPTIONS_URL]: OPTIONS });

        const outcome = await run(store, plan(() => Promise.resolve({ ok: false, kind: kind })), new AbortController().signal);

        assert.deepEqual(outcome, expected, kind);
        assert.equal(store.posts.length, 1, kind + ': no credential is posted');
    }
});

test('a refusal, an unreadable answer or a post that did not arrive ends the ceremony as the store or the widget says', async () => {
    const { run } = passkeyCeremony();
    /** @type {[string, Record<string, import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Posted>, unknown, number][]} */
    const rows = [
        [
            'the options are refused with a page: the visitor goes there with the sentence',
            { [OPTIONS_URL]: { ok: true, json: { ok: false, message: 'Your sign-in has ended. Sign in again.', redirectUrl: LOGIN } } },
            { kind: 'navigate', url: LOGIN, message: 'Your sign-in has ended. Sign in again.' },
            0
        ],
        [
            'the options post did not arrive',
            { [OPTIONS_URL]: { ok: false, kind: 'failed' } },
            { kind: 'show', message: WORDING.failed },
            0
        ],
        [
            'the credential is refused with a sentence alone: the visitor stays and reads it',
            { [OPTIONS_URL]: OPTIONS, [STEP_URL]: { ok: true, json: { ok: false, message: 'This passkey is already registered.' } } },
            { kind: 'show', message: 'This passkey is already registered.' },
            1
        ],
        [
            'the credential\'s answer is unreadable',
            { [OPTIONS_URL]: OPTIONS, [STEP_URL]: { ok: true, json: '<html>' } },
            { kind: 'show', message: WORDING.failed },
            1
        ],
        [
            'the page ended the credential\'s post',
            { [OPTIONS_URL]: OPTIONS, [STEP_URL]: { ok: false, kind: 'aborted' } },
            { kind: 'silent' },
            1
        ]
    ];

    for (const [row, answers, expected, ceremonies] of rows) {
        let asked = 0;
        const outcome = await run(new FakeStore(answers), plan(() => {
            asked++;
            return Promise.resolve({ ok: true, value: CREDENTIAL });
        }), new AbortController().signal);

        assert.deepEqual(outcome, expected, row);
        assert.equal(asked, ceremonies, row + ': the browser was asked ' + ceremonies + ' times');
    }
});

test('a ceremony whose browser call throws ends with the widget\'s sentence instead of a rejection', async () => {
    const { run } = passkeyCeremony();

    const outcome = await run(
        new FakeStore({ [OPTIONS_URL]: OPTIONS }),
        plan(() => Promise.reject(new TypeError('Illegal invocation'))),
        new AbortController().signal
    );

    assert.deepEqual(outcome, { kind: 'show', message: WORDING.failed });
});
