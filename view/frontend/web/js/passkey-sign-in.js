/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Signing in with a passkey on the sign-in page, without typing an address.
 *
 * On a browser with passkeys the widget shows its "Sign in with a passkey" button. Where the browser can also list
 * passkeys in the autofill of the email field, the field's `autocomplete` value gets the `webauthn` token and one
 * request waits for the person to pick a passkey there; it ends when the button is pressed (the button asks the
 * browser's own prompt) and when the visitor leaves the page. It waits again when a press ends with the visitor
 * still on the page (the prompt dismissed, a refusal shown) and when the browser brings the page back from its page
 * cache. Either way the passkey is posted to the sign-in endpoint and the page it answers opens.
 *
 * `x-magento-init` starts the widget on its root with the template's config; the page's `window` is reached only here.
 */
define([
    'Hryvinskyi_WebAuthn/js/webauthn-client',
    'Hryvinskyi_CustomerSignInPasskey/js/passkey-page',
    'Hryvinskyi_CustomerSignInPasskey/js/passkey-widget',
    'Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony',
    'Hryvinskyi_CustomerSignInPasskey/js/widget-config',
    'Hryvinskyi_CustomerSignInPasskey/js/autocomplete-tokens'
], function (
    /** @type {import('Hryvinskyi_WebAuthn/js/webauthn-client').WebAuthnClient} */ client,
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PasskeyPages} */ pages,
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-widget').WidgetFrames} */ widgets,
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').PasskeyCeremony} */ ceremony,
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/widget-config').WidgetConfigs} */ configs,
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/autocomplete-tokens').AutocompleteTokens} */ tokens
) {
    'use strict';

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome} */
    const SILENT = Object.freeze({ kind: 'silent' });

    /**
     * Mark the username field for passkey autofill and wait there for a passkey; nothing when the browser cannot
     *
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/widget-config').WidgetConfig} config
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PasskeyPage} page
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-sign-in').Ceremonies} webauthn
     * @param {(signal: AbortSignal) => Promise<import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome>} wait
     * @param {AbortSignal} signal
     * @returns {Promise<import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome>}
     */
    async function waitInAutofill(config, page, webauthn, wait, signal) {
        if (config.usernameSelector === null || !(await webauthn.isConditionalMediationAvailable(page.port))) {
            return SILENT;
        }
        const field = page.document.querySelector(config.usernameSelector);
        if (field === null || signal.aborted) {
            return SILENT;
        }
        field.setAttribute('autocomplete', tokens.withWebAuthn(field.getAttribute('autocomplete')));

        return wait(signal);
    }

    /**
     * @param {unknown} rawConfig
     * @param {Element} root
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PasskeyPage} page
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-sign-in').Ceremonies} webauthn
     * @returns {() => void}
     */
    function mount(rawConfig, root, page, webauthn) {
        const config = configs.read(rawConfig);
        const frame = widgets.frame(root, page);
        if (frame === null) {
            return function () {
                return undefined;
            };
        }
        const supported = webauthn.isSupported(page.port);
        frame.offer(supported);
        if (!supported) {
            return frame.teardown;
        }

        /**
         * @param {import('Hryvinskyi_WebAuthn/js/webauthn-client').Mediation} mediation
         * @returns {(signal: AbortSignal) => Promise<import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome>}
         */
        function signIn(mediation) {
            return function (signal) {
                return ceremony.run(page, {
                    optionsUrl: config.optionsUrl,
                    stepUrl: config.stepUrl,
                    fields: {},
                    wording: config.wording,
                    ceremony: function (options, ceremonySignal) {
                        return webauthn.get(page.port, options, ceremonySignal, mediation);
                    }
                }, signal);
            };
        }

        /** @type {AbortController} */
        let autofill = new AbortController();
        autofill.abort();
        const endAutofill = function () {
            autofill.abort();
        };
        const waitAgain = function () {
            if (!autofill.signal.aborted || frame.signal.aborted) {
                return;
            }
            autofill = new AbortController();
            page.onLeave(endAutofill, autofill.signal);
            waitInAutofill(config, page, webauthn, signIn('conditional'), autofill.signal).then(frame.show, function () {
                // A username selector the page cannot read offers no autofill; the button still signs in
                return undefined;
            });
        };
        frame.signal.addEventListener('abort', endAutofill, { once: true });
        page.onReturn(waitAgain, frame.signal);
        frame.onPress(signIn('optional'), endAutofill, waitAgain);
        waitAgain();

        return frame.teardown;
    }

    /**
     * @param {unknown} config
     * @param {HTMLElement} root
     * @returns {void}
     */
    function start(config, root) {
        mount(config, root, pages.fromWindow(window), client);
    }

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-sign-in').PasskeyWidget} */
    const widget = Object.assign(start, { mount: mount });

    return widget;
});
