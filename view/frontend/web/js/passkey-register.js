/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Adding a passkey from the Passkeys section of the Sign-in & Security page.
 *
 * On a browser with passkeys the widget shows the name field and the "Add a passkey" button; on one without, the
 * section's note. A press asks the register endpoints for the device's new passkey and posts it with the name typed
 * at that moment; the account page the store answers opens, listing the passkey. A device that already holds one of
 * the account's passkeys is told so. A customer whose sign-in is not recent is sent to sign in again by the store.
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
     * @param {Element | null} element
     * @returns {element is HTMLInputElement}
     */
    function isInput(element) {
        return element !== null && element.tagName === 'INPUT';
    }

    /**
     * The name typed into the section's name field; the store names a passkey given none
     *
     * @param {Element} root
     * @returns {string}
     */
    function typedName(root) {
        const field = root.querySelector('[data-role="passkey-label"]');

        return isInput(field) ? field.value : '';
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
        if (supported) {
            frame.onPress(function (signal) {
                return ceremony.run(page, {
                    optionsUrl: config.optionsUrl,
                    stepUrl: config.stepUrl,
                    fields: { label: typedName(root) },
                    wording: config.wording,
                    ceremony: function (options, ceremonySignal) {
                        return webauthn.create(page.port, options, ceremonySignal);
                    }
                }, signal);
            });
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
