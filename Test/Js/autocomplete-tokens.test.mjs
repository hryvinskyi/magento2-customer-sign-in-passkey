/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A browser lists passkeys in the autofill of a field whose `autocomplete` value ends with the token `webauthn`, and
 * only when the value is valid: `on` and `off` stand alone, so `off webauthn` lists nothing.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { autocompleteTokens } from './load-module.mjs';

test('the email field of the sign-in form ends its autocomplete value with webauthn, in a value a browser accepts', () => {
    const { withWebAuthn } = autocompleteTokens();
    /** @type {[string | null, string, string][]} */
    const rows = [
        [null, 'username webauthn', 'a field with no value is a username field'],
        ['off', 'username webauthn', 'a store that switches autocomplete off prints off, which takes no other token'],
        ['on', 'username webauthn', 'on takes no other token either'],
        ['email', 'email webauthn', 'the field keeps the tokens it has'],
        ['webauthn email', 'email webauthn', 'webauthn is not doubled, and is the last token']
    ];

    for (const [current, expected, row] of rows) {
        assert.equal(withWebAuthn(current), expected, row);
    }
});
