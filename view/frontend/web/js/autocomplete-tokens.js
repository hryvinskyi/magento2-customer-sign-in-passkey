/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The `autocomplete` value that lets a username field list passkeys in its autofill.
 *
 * A browser lists them for a field whose value ends with the token `webauthn`, and only when the whole value is
 * valid. `on` and `off` stand alone: a store that switches autocomplete off prints `off` on its sign-in field, and
 * `off webauthn` is not a value a browser accepts, so such a field, like one with no value, becomes
 * `username webauthn`. Any other value keeps its tokens, with `webauthn` once, last.
 */
define([], function () {
    'use strict';

    /** The values that take no other token */
    const STANDALONE = Object.freeze({ on: true, off: true });

    /**
     * @param {string} token
     * @returns {boolean}
     */
    function standsAlone(token) {
        return Object.prototype.hasOwnProperty.call(STANDALONE, token.toLowerCase());
    }

    /**
     * @param {string | null} current
     * @returns {string}
     */
    function withWebAuthn(current) {
        const tokens = (current || '').trim().split(/\s+/).filter(function (token) {
            return token !== '' && token.toLowerCase() !== 'webauthn' && !standsAlone(token);
        });

        return (tokens.length === 0 ? ['username'] : tokens).concat('webauthn').join(' ');
    }

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/autocomplete-tokens').AutocompleteTokens} */
    const autocompleteTokens = Object.freeze({ withWebAuthn: withWebAuthn });

    return autocompleteTokens;
});
