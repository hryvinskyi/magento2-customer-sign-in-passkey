/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A storefront page as a widget meets it: a document with the template's markup, the store's passkey endpoints
 * answering form posts with what the test tells them, the address bar the widget sends the visitor to, and a
 * WebAuthn client that answers each ceremony as the test tells it and notes what it was asked.
 *
 * The document is happy-dom's. Its types are happy-dom's own, so it is handed to the widgets under the DOM's types:
 * the widgets use no more of it than happy-dom implements.
 */
import { Window } from 'happy-dom';

export const ORIGIN = 'https://shop.example';

/** The config a template prints for a widget, with the endpoints of one page */
export const WORDING = Object.freeze({
    failed: 'The passkey could not be used. Try again or sign in another way.',
    unsupported: 'This browser cannot use passkeys.',
    alreadyRegistered: 'This passkey is already registered.'
});

/**
 * @param {string} optionsRoute
 * @param {string} stepRoute
 * @param {string | null} usernameSelector
 * @returns {Record<string, unknown>}
 */
export function config(optionsRoute, stepRoute, usernameSelector) {
    return {
        optionsUrl: ORIGIN + '/customersignin/passkey/' + optionsRoute + '/',
        stepUrl: ORIGIN + '/customersignin/passkey/' + stepRoute + '/',
        wording: WORDING,
        usernameSelector: usernameSelector
    };
}

/**
 * A value of happy-dom under the DOM type the widgets are written against
 *
 * @template T
 * @param {unknown} value
 * @returns {T}
 */
export function asDom(value) {
    return /** @type {T} */ (value);
}

/**
 * @returns {Promise<void>}
 */
export async function settled() {
    for (let turn = 0; turn < 10; turn++) {
        await new Promise((resolve) => setImmediate(resolve));
    }
}

export class Storefront {
    /**
     * @param {string} markup The body of the page
     * @param {Record<string, unknown>} answers The JSON each endpoint answers, by its address
     */
    constructor(markup, answers) {
        this.window = new Window({ url: ORIGIN + '/customer/account/login/' });
        this.window.document.body.innerHTML = markup;
        this.answers = answers;
        /** @type {{ url: string, method: string | undefined, credentials: string | undefined, fields: Record<string, string> | null }[]} */
        this.posts = [];
        /** @type {string[]} */
        this.navigations = [];
    }

    /**
     * The page's `window`, as far as a widget reaches it
     *
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PageWindow}
     */
    pageWindow() {
        return {
            document: asDom(this.window.document),
            navigator: {},
            PublicKeyCredential: {},
            location: { assign: (url) => { this.navigations.push(url); } },
            fetch: (url, init) => this.answer(url, init),
            addEventListener: (type, listener, options) => this.window.addEventListener(type, asDom(listener), asDom(options))
        };
    }

    /**
     * @param {string} selector
     * @returns {Element}
     */
    element(selector) {
        const element = this.window.document.querySelector(selector);
        if (element === null) {
            throw new Error('The page has no ' + selector);
        }

        return asDom(element);
    }

    /**
     * @param {string} selector
     * @returns {void}
     */
    press(selector) {
        const element = this.window.document.querySelector(selector);
        if (element === null) {
            throw new Error('The page has no ' + selector);
        }
        element.dispatchEvent(new this.window.MouseEvent('click', { bubbles: true }));
    }

    /**
     * The text a person sees in an element, or null while it is hidden
     *
     * @param {string} selector
     * @returns {string | null}
     */
    shown(selector) {
        const element = this.window.document.querySelector(selector);
        if (element === null) {
            throw new Error('The page has no ' + selector);
        }

        return element.closest('[hidden]') === null ? (element.textContent ?? '').trim() : null;
    }

    /**
     * @param {string} url
     * @param {RequestInit} init
     * @returns {Promise<Response>}
     */
    answer(url, init) {
        const body = init.body;
        this.posts.push({
            url: url,
            method: init.method,
            credentials: init.credentials,
            fields: body instanceof URLSearchParams ? Object.fromEntries(body) : null
        });
        if (!Object.prototype.hasOwnProperty.call(this.answers, url)) {
            return Promise.reject(new TypeError('Failed to fetch ' + url));
        }

        return Promise.resolve(new Response(JSON.stringify(this.answers[url])));
    }
}

/**
 * A WebAuthn client whose ceremonies answer what the test tells them
 */
export class FakeClient {
    /**
     * @param {{
     *     supported?: boolean,
     *     conditional?: boolean,
     *     get?: (mediation: string, signal: AbortSignal | undefined) => Promise<import('Hryvinskyi_WebAuthn/js/webauthn-client').CeremonyResult<import('Hryvinskyi_WebAuthn/js/webauthn-client').AssertionJson>>,
     *     create?: () => Promise<import('Hryvinskyi_WebAuthn/js/webauthn-client').CeremonyResult<import('Hryvinskyi_WebAuthn/js/webauthn-client').RegistrationJson>>
     * }} answers
     */
    constructor(answers) {
        this.supported = answers.supported ?? true;
        this.conditional = answers.conditional ?? false;
        this.answers = answers;
        /** @type {{ options: unknown, signal: AbortSignal | undefined, mediation: string }[]} */
        this.gets = [];
        /** @type {{ options: unknown }[]} */
        this.creates = [];
    }

    /**
     * @returns {boolean}
     */
    isSupported() {
        return this.supported;
    }

    /**
     * @returns {Promise<boolean>}
     */
    isConditionalMediationAvailable() {
        return Promise.resolve(this.conditional);
    }

    /**
     * @param {unknown} _port
     * @param {unknown} options
     * @param {AbortSignal | undefined} signal
     * @param {import('Hryvinskyi_WebAuthn/js/webauthn-client').Mediation} mediation
     * @returns {Promise<import('Hryvinskyi_WebAuthn/js/webauthn-client').CeremonyResult<import('Hryvinskyi_WebAuthn/js/webauthn-client').AssertionJson>>}
     */
    get(_port, options, signal, mediation) {
        this.gets.push({ options: options, signal: signal, mediation: mediation });
        const answer = this.answers.get;
        if (answer === undefined) {
            return Promise.reject(new Error('The test expected no sign-in ceremony'));
        }

        return answer(mediation, signal);
    }

    /**
     * @param {unknown} _port
     * @param {unknown} options
     * @returns {Promise<import('Hryvinskyi_WebAuthn/js/webauthn-client').CeremonyResult<import('Hryvinskyi_WebAuthn/js/webauthn-client').RegistrationJson>>}
     */
    create(_port, options) {
        this.creates.push({ options: options });
        const answer = this.answers.create;
        if (answer === undefined) {
            return Promise.reject(new Error('The test expected no registration'));
        }

        return answer();
    }
}

/** An assertion as the client serialises it */
export const ASSERTION = Object.freeze({
    id: 'CQgH',
    rawId: 'CQgH',
    type: 'public-key',
    response: Object.freeze({
        clientDataJSON: 'eyJ0eXBlIjoid2ViYXV0aG4uZ2V0In0',
        authenticatorData: 'AQID',
        signature: 'BAUG',
        userHandle: 'BwgJ'
    })
});

/** A new credential as the client serialises it */
export const REGISTRATION = Object.freeze({
    id: 'CQgH',
    rawId: 'CQgH',
    type: 'public-key',
    response: Object.freeze({
        clientDataJSON: 'eyJ0eXBlIjoid2ViYXV0aG4uY3JlYXRlIn0',
        attestationObject: 'o2NmbXRkbm9uZQ',
        transports: Object.freeze(['internal'])
    })
});

/**
 * A ceremony the browser holds until the signal ends it, as it holds a request for passkey autofill
 *
 * @param {AbortSignal | undefined} signal
 * @returns {Promise<{ ok: false, kind: 'aborted' }>}
 */
export function heldUntilAborted(signal) {
    return new Promise((resolve) => {
        signal?.addEventListener('abort', () => resolve({ ok: false, kind: 'aborted' }), { once: true });
    });
}
