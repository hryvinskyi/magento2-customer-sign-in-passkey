/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The parts every passkey widget shows and hides. A theme's rule for a class (a message box set to `display: block`)
 * outweighs the browser's rule for the `hidden` attribute, so a part printed hidden carries no class: the classes it
 * wears while it shows are named in its `data-shown-class`, and it has them only while it shows.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { settled, Storefront } from './storefront.mjs';
import { loadModule, passkeyPages } from './load-module.mjs';

const MARKUP = '<div id="root">'
    + '<div data-role="passkey-supported" data-shown-class="fieldset" hidden>'
    + '<button type="button" data-role="passkey-action">Add a passkey</button>'
    + '<div role="alert" data-role="passkey-message" data-shown-class="message error" hidden></div>'
    + '</div>'
    + '<p data-role="passkey-unsupported" data-shown-class="message info" hidden>This browser cannot create passkeys.</p>'
    + '</div>';

/**
 * The page with a widget's frame held on its root
 *
 * @returns {{ page: Storefront, frame: import('Hryvinskyi_CustomerSignInPasskey/js/passkey-widget').WidgetFrame }}
 */
function framedPage() {
    const page = new Storefront(MARKUP, {});
    const widgets = /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-widget').WidgetFrames} */ (
        loadModule('Hryvinskyi_CustomerSignInPasskey/js/passkey-widget')
    );
    const frame = widgets.frame(page.element('#root'), passkeyPages().fromWindow(page.pageWindow()));
    assert.ok(frame !== null);

    return { page: page, frame: frame };
}

/**
 * Whether a part is hidden, and the classes it wears
 *
 * @param {Storefront} page
 * @param {string} role
 * @returns {[boolean, string]}
 */
function state(page, role) {
    const part = page.element('[data-role="' + role + '"]');

    return [part.hasAttribute('hidden'), part.getAttribute('class') ?? ''];
}

test('the parts for the browser show with their classes, and the parts not for it stay hidden without them', () => {
    /** @type {[boolean, Record<string, [boolean, string]>][]} */
    const rows = [
        [true, {
            'passkey-supported': [false, 'fieldset'],
            'passkey-unsupported': [true, ''],
            'passkey-message': [true, '']
        }],
        [false, {
            'passkey-supported': [true, ''],
            'passkey-unsupported': [false, 'message info'],
            'passkey-message': [true, '']
        }]
    ];

    for (const [supported, expected] of rows) {
        const { page, frame } = framedPage();

        frame.offer(supported);

        for (const [role, [hidden, classes]] of Object.entries(expected)) {
            assert.deepEqual(state(page, role), [hidden, classes], (supported ? 'supported: ' : 'unsupported: ') + role);
        }
        frame.teardown();
    }
});

test('the message wears its classes while it tells something, and loses them when the next press clears it', async () => {
    const { page, frame } = framedPage();
    frame.offer(true);
    frame.onPress(() => new Promise(() => undefined));

    frame.show({ kind: 'show', message: 'This passkey is already registered.' });
    assert.deepEqual(state(page, 'passkey-message'), [false, 'message error']);

    page.press('[data-role="passkey-action"]');
    await settled();

    assert.deepEqual(state(page, 'passkey-message'), [true, '']);
    frame.teardown();
});
