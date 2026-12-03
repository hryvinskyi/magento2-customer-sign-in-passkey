/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * One passkey ceremony between the store and the browser: the options endpoint is asked, the browser is handed the
 * options, and its credential is posted to the step endpoint as a JSON text, beside the fields the plan adds.
 *
 * It ends in one of three ways. The visitor goes on at the page an endpoint names, with the sentence it gave shown
 * until that page opens. A sentence is shown: the store's own when it gave one, else the widget's for what went
 * wrong. Or nothing is shown, because the person dismissed the browser's prompt or the page ended the ceremony. A
 * ceremony never rejects: what nobody foresaw ends with the widget's sentence for a failure.
 */
define(['Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints'], function (
    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').PasskeyEndpoints} */ endpoints
) {
    'use strict';

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome} */
    const SILENT = Object.freeze({ kind: 'silent' });

    /**
     * The widget's sentence for each way the browser ends a ceremony; null for the ways nobody needs to be told of
     *
     * @satisfies {Record<import('Hryvinskyi_WebAuthn/js/webauthn-client').FailureKind,
     *     keyof import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Wording | null>}
     */
    const BROWSER_FAILURES = Object.freeze({
        cancelled: null,
        aborted: null,
        already_registered: 'alreadyRegistered',
        unsupported: 'unsupported',
        insecure: 'failed',
        failed: 'failed'
    });

    /**
     * @param {string} message
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome}
     */
    function show(message) {
        return { kind: 'show', message: message };
    }

    /**
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').Refusal
     *     | import('Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints').Unreadable} answer
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Wording} wording
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome}
     */
    function refused(answer, wording) {
        if (answer.kind === 'unreadable') {
            return show(wording.failed);
        }
        if (answer.redirectUrl !== null) {
            return { kind: 'navigate', url: answer.redirectUrl, message: answer.message };
        }

        return show(answer.message ?? wording.failed);
    }

    /**
     * A post that came back without an answer
     *
     * @param {'aborted' | 'failed'} kind
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Wording} wording
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome}
     */
    function unanswered(kind, wording) {
        return kind === 'aborted' ? SILENT : show(wording.failed);
    }

    /**
     * @param {import('Hryvinskyi_WebAuthn/js/webauthn-client').FailureKind} kind
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Wording} wording
     * @returns {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome}
     */
    function browserFailed(kind, wording) {
        const sentence = BROWSER_FAILURES[kind];

        return sentence === null ? SILENT : show(wording[sentence]);
    }

    /**
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Poster} poster
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').CeremonyPlan} plan
     * @param {AbortSignal} signal
     * @returns {Promise<import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome>}
     */
    async function ceremony(poster, plan, signal) {
        const optionsPosted = await poster.post(plan.optionsUrl, {}, signal);
        if (!optionsPosted.ok) {
            return unanswered(optionsPosted.kind, plan.wording);
        }
        const options = endpoints.readOptions(optionsPosted.json);
        if (!options.ok) {
            return refused(options, plan.wording);
        }
        const credential = await plan.ceremony(options.options, signal);
        if (!credential.ok) {
            return browserFailed(credential.kind, plan.wording);
        }
        const stepPosted = await poster.post(
            plan.stepUrl,
            Object.assign({ credential: JSON.stringify(credential.value) }, plan.fields),
            signal
        );
        if (!stepPosted.ok) {
            return unanswered(stepPosted.kind, plan.wording);
        }
        const step = endpoints.readStep(stepPosted.json);

        return step.ok ? { kind: 'navigate', url: step.redirectUrl, message: null } : refused(step, plan.wording);
    }

    /**
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Poster} poster
     * @param {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').CeremonyPlan} plan
     * @param {AbortSignal} signal
     * @returns {Promise<import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').Outcome>}
     */
    function run(poster, plan, signal) {
        return ceremony(poster, plan, signal).catch(function () {
            return signal.aborted ? SILENT : show(plan.wording.failed);
        });
    }

    /** @type {import('Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony').PasskeyCeremony} */
    const passkeyCeremony = Object.freeze({ run: run });

    return passkeyCeremony;
});
