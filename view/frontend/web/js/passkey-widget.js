/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The part of the page every passkey widget shares: its root, held once however often the widget is started on it,
 * the button that starts a ceremony, and the message that tells how one ended.
 *
 * The template marks the parts by `data-role`: `passkey-action` (the button), `passkey-message` (the message, a
 * `role="alert"` element), `passkey-supported` (what only a browser with passkeys is shown) and `passkey-unsupported`
 * (the note for one without). Every part is printed hidden; the widget shows what applies. A ceremony that sends the
 * visitor on shows its sentence, when it has one, until the next page opens.
 *
 * A theme's rule for a class (a message box set to `display: block`) outweighs the browser's rule for the `hidden`
 * attribute, so a part printed hidden carries no class. The classes it wears while it shows are named in its
 * `data-shown-class`, and the widget puts them on when it shows the part and takes them off when it hides it.
 */
define([], function () {
    'use strict';

    /** The roots a widget holds; a root started a second time is left as it is */
    const held = new WeakSet();

    /**
     * Show or hide a part, with the classes it wears only while it shows
     *
     * @param {Element} part
     * @param {boolean} shown
     * @returns {void}
     */
    function display(part, shown) {
        part.toggleAttribute('hidden', !shown);
        (part.getAttribute('data-shown-class') || '').split(/\s+/).forEach(function (name) {
            if (name !== '') {
                part.classList.toggle(name, shown);
            }
        });
    }

    /**
     * @param {Element} root
     * @param {string} role
     * @param {boolean} shown
     * @returns {void}
     */
    function reveal(root, role, shown) {
        root.querySelectorAll('[data-role="' + role + '"]').forEach(function (part) {
            display(part, shown);
        });
    }

    /**
     * The root's button and message, or null when it lacks one
     *
     * @param {Element} root
     * @returns {{ action: Element, message: Element } | null}
     */
    function partsOf(root) {
        const action = root.querySelector('[data-role="passkey-action"]');
        const message = root.querySelector('[data-role="passkey-message"]');

        return action === null || message === null ? null : { action: action, message: message };
    }

    /**
     * @param {Element} root
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-page').PasskeyPage} page
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-widget').WidgetFrame | null}
     */
    function frame(root, page) {
        const parts = partsOf(root);
        if (held.has(root) || parts === null) {
            return null;
        }
        held.add(root);
        const action = parts.action;
        const message = parts.message;
        const lifetime = new AbortController();
        let running = false;
        /** @type {() => void} */
        let pressed = function () {
            return undefined;
        };

        /**
         * @param {string} sentence An empty one hides the message
         * @returns {void}
         */
        function tell(sentence) {
            message.textContent = sentence;
            display(message, sentence !== '');
        }

        /** @type {{ [K in keyof import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').OutcomeKinds]:
         *     (outcome: import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome<K>) => void }} */
        const endings = {
            navigate: function (outcome) {
                tell(outcome.message ?? '');
                page.navigate(outcome.url);
            },
            show: function (outcome) {
                tell(outcome.message);
            },
            silent: function () {
                return undefined;
            }
        };

        /**
         * @template {keyof import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').OutcomeKinds} K
         * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome<K>} outcome
         * @returns {void}
         */
        function show(outcome) {
            endings[outcome.kind](outcome);
        }

        /**
         * @param {(signal: AbortSignal) => Promise<import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome>} flow
         * @param {() => void} [starting]
         * @param {() => void} [stayed]
         * @returns {void}
         */
        function onPress(flow, starting, stayed) {
            pressed = function () {
                if (running) {
                    return;
                }
                running = true;
                action.toggleAttribute('disabled', true);
                tell('');
                if (starting !== undefined) {
                    starting();
                }
                const press = new AbortController();
                const listening = new AbortController();
                const end = function () {
                    press.abort();
                };
                lifetime.signal.addEventListener('abort', end, { signal: listening.signal });
                page.onLeave(end, listening.signal);
                const release = function () {
                    running = false;
                    action.toggleAttribute('disabled', false);
                    listening.abort();
                };
                const over = function () {
                    if (stayed !== undefined && !lifetime.signal.aborted) {
                        stayed();
                    }
                };
                flow(press.signal).then(function (outcome) {
                    release();
                    show(outcome);
                    if (outcome.kind !== 'navigate') {
                        over();
                    }
                }, function () {
                    release();
                    over();
                });
            };
            action.addEventListener('click', pressed, { signal: lifetime.signal });
        }

        return Object.freeze({
            signal: lifetime.signal,
            offer: function (/** @type {boolean} */ supported) {
                reveal(root, 'passkey-supported', supported);
                reveal(root, 'passkey-unsupported', !supported);
            },
            onPress: onPress,
            ask: function () {
                if (!lifetime.signal.aborted) {
                    pressed();
                }
            },
            show: show,
            teardown: function () {
                lifetime.abort();
                held.delete(root);
            }
        });
    }

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-widget').WidgetFrames} */
    const widgetFrames = Object.freeze({ frame: frame });

    return widgetFrames;
});
