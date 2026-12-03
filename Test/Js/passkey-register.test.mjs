/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The Passkeys section of the Sign-in & Security page: a name field and an "Add a passkey" button on a browser with
 * passkeys, a note on one without.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { config, FakeClient, ORIGIN, REGISTRATION, settled, Storefront, WORDING } from './storefront.mjs';
import { passkeyPages, passkeyWidget } from './load-module.mjs';

const OPTIONS_URL = ORIGIN + '/customersignin/passkey/registerOptions/';
const REGISTER_URL = ORIGIN + '/customersignin/passkey/register/';
const SECURITY = ORIGIN + '/customersignin/security/';
const MARKUP = '<div id="customer-signin-passkey-section">'
    + '<div data-role="passkey-supported" hidden>'
    + '<input type="text" data-role="passkey-label" maxlength="64">'
    + '<button type="button" data-role="passkey-action">Add a passkey</button>'
    + '<div role="alert" data-role="passkey-message" hidden></div>'
    + '</div>'
    + '<p data-role="passkey-unsupported" hidden>This browser cannot create passkeys.</p>'
    + '</div>';

/**
 * The account's section with the widget started on it
 *
 * @param {FakeClient} client
 * @returns {{ page: Storefront, teardown: () => void }}
 */
function accountSection(client) {
    const page = new Storefront(MARKUP, {
        [OPTIONS_URL]: { ok: true, options: { challenge: 'aGVsbG8' } },
        [REGISTER_URL]: { ok: true, redirectUrl: SECURITY }
    });
    const teardown = passkeyWidget('passkey-register').mount(
        config('registerOptions', 'register', null),
        page.element('#customer-signin-passkey-section'),
        passkeyPages().fromWindow(page.pageWindow()),
        client
    );

    return { page: page, teardown: teardown };
}

test('a new passkey is posted with the name typed before the press, and the account page it answers opens', async () => {
    const client = new FakeClient({ create: () => Promise.resolve({ ok: true, value: REGISTRATION }) });
    const { page, teardown } = accountSection(client);
    await settled();

    const label = page.window.document.querySelector('[data-role="passkey-label"]');
    assert.ok(label !== null && 'value' in label);
    label.value = 'Work laptop';
    page.press('[data-role="passkey-action"]');
    await settled();

    assert.deepEqual(client.creates.map((asked) => asked.options), [{ challenge: 'aGVsbG8' }]);
    assert.deepEqual(page.posts.map((post) => [post.url, post.fields]), [
        [OPTIONS_URL, { form_key: '' }],
        [REGISTER_URL, { form_key: '', credential: JSON.stringify(REGISTRATION), label: 'Work laptop' }]
    ]);
    assert.deepEqual(page.navigations, [SECURITY]);
    teardown();
});

test('a device that already holds one of the account\'s passkeys shows that it is already registered', async () => {
    const client = new FakeClient({ create: () => Promise.resolve({ ok: false, kind: 'already_registered' }) });
    const { page, teardown } = accountSection(client);
    await settled();

    page.press('[data-role="passkey-action"]');
    await settled();

    assert.equal(page.shown('[data-role="passkey-message"]'), WORDING.alreadyRegistered);
    assert.deepEqual(page.navigations, []);
    teardown();
});

test('a browser without passkeys is shown the note in place of the name field and the button', async () => {
    const { page, teardown } = accountSection(new FakeClient({ supported: false }));
    await settled();

    assert.equal(page.shown('[data-role="passkey-unsupported"]'), 'This browser cannot create passkeys.');
    assert.equal(page.shown('[data-role="passkey-action"]'), null);
    teardown();
});
