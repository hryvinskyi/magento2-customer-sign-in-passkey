/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Finishing a sign-in that waits for its second step with one of the customer's passkeys.
 *
 * On a browser with passkeys the widget asks for the passkey as soon as the page opens: the verify endpoints offer
 * the waiting customer's own passkeys, and the page they answer opens. Its "Sign in with a passkey" button stays for
 * when the person dismissed that prompt or the browser asks only after a press.
 *
 * `x-magento-init` starts the widget on its root with the template's config; the page's `window` is reached only here.
 */
define([
    'Hryvinskyi_WebAuthn/js/webauthn-client',
    'Hryvinskyi_CustomerSignInPasskey/js/passkey-page',
    'Hryvinskyi_CustomerSignInPasskey/js/passkey-widget',
    'Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony',
    'Hryvinskyi_CustomerSignInPasskey/js/widget-config'
], function (
    /** @type {import('Hryvinskyi_WebAuthn/js/webauthn-client').WebAuthnClient} */ client,
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PasskeyPages} */ pages,
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-widget').WidgetFrames} */ widgets,
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').PasskeyCeremony} */ ceremony,
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/widget-config').WidgetConfigs} */ configs
) {
    'use strict';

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
        if (supported) {
            frame.onPress(function (signal) {
                return ceremony.run(page, {
                    optionsUrl: config.optionsUrl,
                    stepUrl: config.stepUrl,
                    fields: {},
                    wording: config.wording,
                    ceremony: function (options, ceremonySignal) {
                        return webauthn.get(page.port, options, ceremonySignal, 'optional');
                    }
                }, signal);
            });
            frame.ask();
        }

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
