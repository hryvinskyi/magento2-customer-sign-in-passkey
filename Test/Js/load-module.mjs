/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Loads the widgets' modules the way RequireJS runs them: each file is called as a function of a `define` that
 * resolves the module ids it asks for, from this module's scripts and from the WebAuthn client's, and keeps what the
 * factory returns. Every load starts from nothing, so a module's own state (the roots a widget holds) is the test's
 * alone. The files run in the test's realm and see no `window`, `document` or `navigator`.
 */
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

/** Where the scripts of each module id prefix are, from this directory */
const LOCATIONS = Object.freeze({
    'Hryvinskyi_CustomerSignInPasskey/js/': '../../view/frontend/web/js/',
    'Hryvinskyi_WebAuthn/js/': '../../../WebAuthn/view/base/web/js/'
});

/**
 * @param {string} id
 * @returns {string}
 */
function fileOf(id) {
    for (const [prefix, directory] of Object.entries(LOCATIONS)) {
        if (id.startsWith(prefix)) {
            return fileURLToPath(new URL(directory + id.slice(prefix.length) + '.js', import.meta.url));
        }
    }
    throw new Error('The tests know no module ' + id);
}

/**
 * @param {string} id
 * @param {Map<string, unknown>} loaded
 * @returns {unknown}
 */
function load(id, loaded) {
    if (loaded.has(id)) {
        return loaded.get(id);
    }
    const file = fileOf(id);
    /** @type {unknown[]} */
    const exported = [];
    /**
     * @param {readonly string[]} dependencies
     * @param {(...modules: unknown[]) => unknown} factory
     */
    const define = (dependencies, factory) => {
        exported.push(factory(...dependencies.map((dependency) => load(dependency, loaded))));
    };
    vm.compileFunction(readFileSync(file, 'utf8'), ['define'], { filename: file })(define);
    if (exported.length !== 1) {
        throw new Error(file + ' must define one module; it defined ' + exported.length);
    }
    loaded.set(id, exported[0]);

    return exported[0];
}

/**
 * A module and everything it asks for, loaded afresh
 *
 * @param {string} id
 * @returns {unknown}
 */
export function loadModule(id) {
    return load(id, new Map());
}

/** @returns {import('Hryvinskyi_CustomerSignInPasskey/js/autocomplete-tokens').AutocompleteTokens} */
export function autocompleteTokens() {
    return /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/autocomplete-tokens').AutocompleteTokens} */ (
        loadModule('Hryvinskyi_CustomerSignInPasskey/js/autocomplete-tokens')
    );
}

/** @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').PasskeyEndpoints} */
export function passkeyEndpoints() {
    return /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').PasskeyEndpoints} */ (
        loadModule('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints')
    );
}

/** @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').PasskeyCeremony} */
export function passkeyCeremony() {
    return /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').PasskeyCeremony} */ (
        loadModule('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony')
    );
}

/** @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PasskeyPages} */
export function passkeyPages() {
    return /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PasskeyPages} */ (
        loadModule('Hryvinskyi_CustomerSignInPasskey/js/passkey-page')
    );
}

/**
 * One of the three widgets the templates start
 *
 * @param {'passkey-sign-in' | 'passkey-verify' | 'passkey-register'} name
 * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-sign-in').PasskeyWidget}
 */
export function passkeyWidget(name) {
    return /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-sign-in').PasskeyWidget} */ (
        loadModule('Hryvinskyi_CustomerSignInPasskey/js/' + name)
    );
}
