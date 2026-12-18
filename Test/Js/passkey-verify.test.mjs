/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The second-step page's passkey widget: a "Sign in with a passkey" button that finishes the sign-in waiting for its
 * second step.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { ASSERTION, config, FakeClient, ORIGIN, settled, Storefront } from './storefront.mjs';
import { passkeyPages, passkeyWidget } from './load-module.mjs';

const OPTIONS_URL = ORIGIN + '/customersignin/passkey/verifyOptions/';
const VERIFY_URL = ORIGIN + '/customersignin/passkey/verify/';
const ACCOUNT = ORIGIN + '/customer/account/';

const MARKUP = '<div id="customer-signin-passkey-verify">'
    + '<div data-role="passkey-supported" hidden>'
    + '<button type="button" data-role="passkey-action">Sign in with a passkey</button>'
    + '<div role="alert" data-role="passkey-message" hidden></div>'
    + '</div>'
    + '</div>';

/**
 * The second-step page with the widget started on it
 *
 * @param {FakeClient} client
 * @returns {{ page: Storefront, teardown: () => void }}
 */
function secondStepPage(client) {
    const page = new Storefront(MARKUP, {
        [OPTIONS_URL]: { ok: true, options: { challenge: 'aGVsbG8', allowCredentials: [] } },
        [VERIFY_URL]: { ok: true, redirectUrl: ACCOUNT }
    });
    const teardown = passkeyWidget('passkey-verify').mount(
        config('verifyOptions', 'verify', null),
        page.element('#customer-signin-passkey-verify'),
        passkeyPages().fromWindow(page.pageWindow()),
        client
    );

    return { page: page, teardown: teardown };
}

test('the second-step page asks for the passkey as soon as it opens, and the waiting sign-in finishes through the verify endpoints', async () => {
    const client = new FakeClient({ get: () => Promise.resolve({ ok: true, value: ASSERTION }) });
    const { page, teardown } = secondStepPage(client);
    await settled();

    assert.deepEqual(client.gets.map((asked) => asked.mediation), ['optional']);
    assert.deepEqual(page.posts.map((post) => [post.url, post.fields?.['credential']]), [
        [OPTIONS_URL, undefined],
        [VERIFY_URL, JSON.stringify(ASSERTION)]
    ]);
    assert.deepEqual(page.navigations, [ACCOUNT]);
    teardown();
});

test('a prompt the person dismissed leaves the button, which asks for the passkey again', async () => {
    let asked = 0;
    const client = new FakeClient({
        get: () => asked++ === 0
            ? Promise.resolve({ ok: false, kind: 'cancelled' })
            : Promise.resolve({ ok: true, value: ASSERTION })
    });
    const { page, teardown } = secondStepPage(client);
    await settled();

    assert.deepEqual(page.navigations, []);
    assert.equal(page.element('[data-role="passkey-action"]').hasAttribute('disabled'), false);

    page.press('[data-role="passkey-action"]');
    await settled();

    assert.deepEqual(client.gets.map((asked) => asked.mediation), ['optional', 'optional']);
    assert.deepEqual(page.navigations, [ACCOUNT]);
    teardown();
});
