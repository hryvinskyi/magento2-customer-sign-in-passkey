/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The answers of the store's passkey endpoints, read before a widget acts on them.
 *
 * An options endpoint answers `{ok: true, options}`; the endpoint a credential is posted to answers
 * `{ok: true, redirectUrl}`, the page the visitor goes on at. A refusal is `{ok: false}` with the sentence to show,
 * the page to go to, or both: a change refused until the customer signs in again names the sign-in page alone. An
 * answer of any other shape, a refusal that says nothing, or an address that is not a web page, is unreadable.
 */
define([], function () {
    'use strict';

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').Unreadable} */
    const UNREADABLE = Object.freeze({ ok: false, kind: 'unreadable' });

    /**
     * @param {unknown} value
     * @returns {value is Record<string, unknown>}
     */
    function isRecord(value) {
        return typeof value === 'object' && value !== null && !Array.isArray(value);
    }

    /**
     * @param {unknown} value
     * @returns {value is string}
     */
    function isWebAddress(value) {
        return typeof value === 'string' && /^https?:\/\//i.test(value);
    }

    /**
     * A text member the answer may leave out: null when it did, undefined when it holds something it may not
     *
     * @param {Record<string, unknown>} json
     * @param {string} key
     * @param {(value: string) => boolean} accepts
     * @returns {string | null | undefined}
     */
    function optionalText(json, key, accepts) {
        const value = json[key];
        if (value === undefined || value === null || value === '') {
            return null;
        }

        return typeof value === 'string' && accepts(value) ? value : undefined;
    }

    /**
     * @param {Record<string, unknown>} json
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').Refusal
     *     | import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').Unreadable}
     */
    function refusal(json) {
        const message = optionalText(json, 'message', function () {
            return true;
        });
        const redirectUrl = optionalText(json, 'redirectUrl', isWebAddress);
        if (message === undefined || redirectUrl === undefined || (message === null && redirectUrl === null)) {
            return UNREADABLE;
        }

        return { ok: false, kind: 'refused', message: message, redirectUrl: redirectUrl };
    }

    /**
     * The answer as an object that says whether the step went through, or null
     *
     * @param {unknown} json
     * @returns {Record<string, unknown> | null}
     */
    function answer(json) {
        return isRecord(json) && typeof json.ok === 'boolean' ? json : null;
    }

    /**
     * @param {unknown} json
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').OptionsAnswer}
     */
    function readOptions(json) {
        const read = answer(json);
        if (read === null) {
            return UNREADABLE;
        }
        if (read.ok === false) {
            return refusal(read);
        }

        return isRecord(read.options) ? { ok: true, options: read.options } : UNREADABLE;
    }

    /**
     * @param {unknown} json
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').StepAnswer}
     */
    function readStep(json) {
        const read = answer(json);
        if (read === null) {
            return UNREADABLE;
        }
        if (read.ok === false) {
            return refusal(read);
        }

        return isWebAddress(read.redirectUrl) ? { ok: true, redirectUrl: read.redirectUrl } : UNREADABLE;
    }

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').PasskeyEndpoints} */
    const passkeyEndpoints = Object.freeze({ readOptions: readOptions, readStep: readStep });

    return passkeyEndpoints;
});
