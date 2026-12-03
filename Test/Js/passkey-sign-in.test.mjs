/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The sign-in page's passkey widget: a "Sign in with a passkey" button under the sign-in form, and, where the browser
 * lists passkeys in the autofill of the email field, a request that waits for the person to pick one there.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { asDom, ASSERTION, config, FakeClient, heldUntilAborted, ORIGIN, settled, Storefront } from './storefront.mjs';
import { passkeyPages, passkeyWidget } from './load-module.mjs';

const OPTIONS_URL = ORIGIN + '/customersignin/passkey/signInOptions/';
const SIGN_IN_URL = ORIGIN + '/customersignin/passkey/signIn/';
const ACCOUNT = ORIGIN + '/customer/account/';
const CONFIG = config('signInOptions', 'signIn', '#email');
const ANSWERS = Object.freeze({
    [OPTIONS_URL]: { ok: true, options: { challenge: 'aGVsbG8' } },
    [SIGN_IN_URL]: { ok: true, redirectUrl: ACCOUNT }
});
const MARKUP = '<form id="login-form">'
    + '<input type="hidden" name="form_key" value="printedKey">'
    + '<input name="login[username]" id="email" type="email">'
    + '</form>'
    + '<div id="customer-signin-passkey">'
    + '<div data-role="passkey-supported" hidden>'
    + '<button type="button" data-role="passkey-action">Sign in with a passkey</button>'
    + '<div role="alert" data-role="passkey-message" hidden></div>'
    + '</div>'
    + '</div>';

/**
 * The sign-in page with the widget started on it
 *
 * @param {FakeClient} client
 * @returns {{ page: Storefront, widget: import('Hryvinskyi_CustomerSignInPasskey/js/passkey-sign-in').PasskeyWidget, teardown: () => void }}
 */
function signInPage(client) {
    const page = new Storefront(MARKUP, { ...ANSWERS });
    page.window.document.cookie = 'form_key=visitorKey';
    const widget = passkeyWidget('passkey-sign-in');
    const teardown = widget.mount(
        CONFIG,
        page.element('#customer-signin-passkey'),
        passkeyPages().fromWindow(page.pageWindow()),
        client
    );

    return { page: page, widget: widget, teardown: teardown };
}

test('a passkey picked at the button is posted to the sign-in endpoint as a form, and the page it answers opens', async () => {
    const client = new FakeClient({ get: () => Promise.resolve({ ok: true, value: ASSERTION }) });
    const { page, teardown } = signInPage(client);
    await settled();

    assert.equal(page.shown('[data-role="passkey-action"]'), 'Sign in with a passkey');
    page.press('[data-role="passkey-action"]');
    await settled();

    assert.deepEqual(client.gets.map((asked) => [asked.mediation, asked.options]), [['optional', { challenge: 'aGVsbG8' }]]);
    assert.deepEqual(page.posts, [
        { url: OPTIONS_URL, method: 'POST', credentials: 'same-origin', fields: { form_key: 'visitorKey' } },
        {
            url: SIGN_IN_URL,
            method: 'POST',
            credentials: 'same-origin',
            fields: { form_key: 'visitorKey', credential: JSON.stringify(ASSERTION) }
        }
    ]);
    assert.deepEqual(page.navigations, [ACCOUNT]);
    teardown();
});

test('a passkey prompt the person dismissed shows nothing and signs nobody in', async () => {
    const client = new FakeClient({ get: () => Promise.resolve({ ok: false, kind: 'cancelled' }) });
    const { page, teardown } = signInPage(client);
    await settled();

    page.press('[data-role="passkey-action"]');
    await settled();

    assert.equal(page.shown('[data-role="passkey-message"]'), null);
    assert.deepEqual(page.posts.map((post) => post.url), [OPTIONS_URL]);
    assert.deepEqual(page.navigations, []);
    teardown();
});

test('where the browser lists passkeys in autofill, the email field offers them, the request waits until the button is pressed, and waits again once the press ends on the page', async () => {
    const client = new FakeClient({
        conditional: true,
        get: (mediation, signal) => mediation === 'conditional'
            ? heldUntilAborted(signal)
            : Promise.resolve({ ok: false, kind: 'cancelled' })
    });
    const { page, teardown } = signInPage(client);
    await settled();

    assert.equal(page.element('#email').getAttribute('autocomplete'), 'username webauthn');
    assert.deepEqual(client.gets.map((asked) => [asked.mediation, asked.signal?.aborted]), [['conditional', false]]);

    page.press('[data-role="passkey-action"]');
    await settled();

    assert.deepEqual(client.gets.map((asked) => [asked.mediation, asked.signal?.aborted]), [
        ['conditional', true],
        ['optional', false],
        ['conditional', false]
    ]);
    teardown();
});

test('leaving the page ends the request that waits for the autofill', async () => {
    const client = new FakeClient({ conditional: true, get: (_mediation, signal) => heldUntilAborted(signal) });
    const { page, teardown } = signInPage(client);
    await settled();

    page.window.dispatchEvent(new page.window.Event('pagehide'));

    assert.equal(client.gets[0]?.signal?.aborted, true);
    teardown();
});

/**
 * A page event as the browser fires it when a page is shown, from its cache or not
 *
 * @param {Storefront} page
 * @param {boolean} persisted
 * @returns {import('happy-dom').Event}
 */
function pageShow(page, persisted) {
    const event = new page.window.Event('pageshow');
    Object.defineProperty(event, 'persisted', { value: persisted });

    return asDom(event);
}

test('a press whose passkey signs in leaves for the next page and does not wait in the autofill again', async () => {
    const client = new FakeClient({
        conditional: true,
        get: (mediation, signal) => mediation === 'conditional'
            ? heldUntilAborted(signal)
            : Promise.resolve({ ok: true, value: ASSERTION })
    });
    const { page, teardown } = signInPage(client);
    await settled();

    page.press('[data-role="passkey-action"]');
    await settled();

    assert.deepEqual(page.navigations, [ACCOUNT]);
    assert.deepEqual(client.gets.map((asked) => asked.mediation), ['conditional', 'optional']);
    teardown();
});

test('a page brought back from the browser\'s page cache waits in the autofill again; a page shown afresh does not', async () => {
    const client = new FakeClient({ conditional: true, get: (_mediation, signal) => heldUntilAborted(signal) });
    const { page, teardown } = signInPage(client);
    await settled();

    page.window.dispatchEvent(new page.window.Event('pagehide'));
    page.window.dispatchEvent(pageShow(page, false));
    await settled();
    assert.deepEqual(client.gets.map((asked) => asked.signal?.aborted), [true]);

    page.window.dispatchEvent(pageShow(page, true));
    await settled();
    assert.deepEqual(client.gets.map((asked) => [asked.mediation, asked.signal?.aborted]), [
        ['conditional', true],
        ['conditional', false]
    ]);
    teardown();
});

test('a widget started twice on its root signs in once per press', async () => {
    const client = new FakeClient({ get: () => Promise.resolve({ ok: false, kind: 'cancelled' }) });
    const { page, widget, teardown } = signInPage(client);
    const again = widget.mount(
        CONFIG,
        page.element('#customer-signin-passkey'),
        passkeyPages().fromWindow(page.pageWindow()),
        client
    );
    await settled();

    page.press('[data-role="passkey-action"]');
    await settled();

    assert.equal(page.posts.length, 1);
    again();
    teardown();
});

test('the form key posted is the one the page holds when the person presses, not when the widget started', async () => {
    const client = new FakeClient({ get: () => Promise.resolve({ ok: false, kind: 'cancelled' }) });
    const { page, teardown } = signInPage(client);
    await settled();

    page.window.document.cookie = 'form_key=renewedKey';
    page.press('[data-role="passkey-action"]');
    await settled();

    assert.equal(page.posts[0]?.fields?.['form_key'], 'renewedKey');
    teardown();
});
