/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The config a passkey template hands its widget through `x-magento-init`: the options endpoint and the endpoint the
 * browser's credential goes to, the sentences the store translated for what the endpoints do not tell, and, on the
 * sign-in page, the username field that lists passkeys in its autofill.
 *
 * The sign-in page is stored by the full-page cache, so the config holds addresses and wording only: nothing of the
 * visitor, and no form key. A config without a member a widget needs is refused, so that the widget never starts on
 * half of it.
 */
define([], function () {
    'use strict';

    /**
     * @param {unknown} value
     * @returns {value is Record<string, unknown>}
     */
    function isRecord(value) {
        return typeof value === 'object' && value !== null && !Array.isArray(value);
    }

    /**
     * @param {Record<string, unknown>} config
     * @param {string} key
     * @param {string} path
     * @returns {string}
     */
    function text(config, key, path) {
        const value = config[key];
        if (typeof value !== 'string' || value === '') {
            throw new TypeError('The passkey widget\'s config needs the text ' + path + key);
        }

        return value;
    }

    /**
     * @param {unknown} config
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/widget-config').WidgetConfig}
     */
    function read(config) {
        if (!isRecord(config) || !isRecord(config.wording)) {
            throw new TypeError('The passkey widget\'s config needs its endpoints and its wording');
        }
        const wording = config.wording;
        const usernameSelector = config.usernameSelector;

        return Object.freeze({
            optionsUrl: text(config, 'optionsUrl', ''),
            stepUrl: text(config, 'stepUrl', ''),
            wording: Object.freeze({
                failed: text(wording, 'failed', 'wording.'),
                unsupported: text(wording, 'unsupported', 'wording.'),
                alreadyRegistered: text(wording, 'alreadyRegistered', 'wording.')
            }),
            usernameSelector: typeof usernameSelector === 'string' && usernameSelector !== '' ? usernameSelector : null
        });
    }

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/widget-config').WidgetConfigs} */
    const widgetConfigs = Object.freeze({ read: read });

    return widgetConfigs;
});
