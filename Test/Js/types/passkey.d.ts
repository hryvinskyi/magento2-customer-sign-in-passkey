/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * The type surface of the storefront's passkey widgets, under the module ids the page's RequireJS loads them by.
 *
 * Every widget runs the same ceremony: it asks a passkey endpoint for options, hands them to the browser, and posts
 * the browser's answer to the next endpoint, which says where the visitor goes on or why it refused. The pure parts
 * (the endpoints' answers, the autocomplete rule, the ceremony) know no page; the page's parts (the form posts, the
 * form key, the navigation) arrive as a port built from `window` by the widget that is started.
 */

declare module 'Hryvinskyi_CustomerSignInPasskey/js/autocomplete-tokens' {
    export interface AutocompleteTokens {
        /**
         * The `autocomplete` value that lets a username field list passkeys in its autofill: `webauthn` as the last
         * token. A field with no value, or with one of the values that stand alone (`on`, `off`), becomes
         * `username webauthn`; any other value keeps its tokens.
         */
        withWebAuthn(current: string | null): string;
    }
}

declare module 'Hryvinskyi_CustomerSignInPasskey/js/passkey-endpoints' {
    /** A refusal told by the endpoint: the sentence to show, and the page to go to; either may be absent */
    export interface Refusal {
        readonly ok: false;
        readonly kind: 'refused';
        readonly message: string | null;
        readonly redirectUrl: string | null;
    }

    /** An answer of a shape no passkey endpoint gives */
    export interface Unreadable {
        readonly ok: false;
        readonly kind: 'unreadable';
    }

    /** The answer of an options endpoint: the options for the browser's ceremony */
    export type OptionsAnswer = { readonly ok: true; readonly options: unknown } | Refusal | Unreadable;

    /** The answer of the endpoint the browser's credential is posted to: the page the visitor goes on at */
    export type StepAnswer = { readonly ok: true; readonly redirectUrl: string } | Refusal | Unreadable;

    export interface PasskeyEndpoints {
        readOptions(json: unknown): OptionsAnswer;

        readStep(json: unknown): StepAnswer;
    }
}

declare module 'Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony' {
    import type { CeremonyResult } from 'Hryvinskyi_WebAuthn/js/webauthn-client';

    /** The form fields of a post, besides the form key, which the poster adds */
    export type Fields = Readonly<Record<string, string>>;

    /** What a post came back with: the body it answered, or why there is none */
    export type Posted =
        | { readonly ok: true; readonly json: unknown }
        | { readonly ok: false; readonly kind: 'aborted' | 'failed' };

    /** Posts a form to an endpoint of the store; never rejects */
    export interface Poster {
        post(url: string, fields: Fields, signal: AbortSignal): Promise<Posted>;
    }

    /** The sentences a widget shows for what the endpoints do not tell, translated by the store */
    export interface Wording {
        readonly failed: string;
        readonly unsupported: string;
        readonly alreadyRegistered: string;
    }

    export interface CeremonyPlan {
        readonly optionsUrl: string;
        readonly stepUrl: string;
        /** Sent beside the credential */
        readonly fields: Fields;
        readonly wording: Wording;

        /** Asks the browser, with the options the endpoint answered */
        ceremony(options: unknown, signal: AbortSignal): Promise<CeremonyResult<unknown>>;
    }

    /**
     * The ways a ceremony ends, with what each carries: the visitor goes on at a page (with a sentence to show until
     * it opens, when the store gave one), a sentence is shown, or nothing is shown because the person or the page
     * ended it
     */
    export interface OutcomeKinds {
        navigate: { readonly url: string; readonly message: string | null };
        show: { readonly message: string };
        silent: Record<never, never>;
    }

    /** How a ceremony ended */
    export type Outcome<K extends keyof OutcomeKinds = keyof OutcomeKinds> =
        { [P in K]: { readonly kind: P } & OutcomeKinds[P] }[K];

    export interface PasskeyCeremony {
        /** Runs one ceremony; never rejects */
        run(poster: Poster, plan: CeremonyPlan, signal: AbortSignal): Promise<Outcome>;
    }
}

declare module 'Hryvinskyi_CustomerSignInPasskey/js/passkey-page' {
    import type { WebAuthnPort } from 'Hryvinskyi_WebAuthn/js/webauthn-client';
    import type { Poster } from 'Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony';

    /** What a widget needs of the page's `window` */
    export interface PageWindow {
        readonly document: Document;
        readonly navigator: { readonly credentials?: Pick<CredentialsContainer, 'create' | 'get'> | undefined };
        readonly PublicKeyCredential?: WebAuthnPort['PublicKeyCredential'];
        readonly location: { assign(url: string): void };

        fetch(url: string, init: RequestInit): Promise<Response>;

        addEventListener(type: 'pagehide', listener: () => void, options: AddEventListenerOptions): void;
        addEventListener(
            type: 'pageshow',
            listener: (event: { readonly persisted?: boolean }) => void,
            options: AddEventListenerOptions
        ): void;
    }

    /** The page as the widgets reach it */
    export interface PasskeyPage extends Poster {
        readonly port: WebAuthnPort;
        readonly document: Document;

        navigate(url: string): void;

        /** Calls the listener when the visitor leaves the page, until the signal is aborted */
        onLeave(listener: () => void, signal: AbortSignal): void;

        /** Calls the listener when the browser brings the page back from its page cache, until the signal is aborted */
        onReturn(listener: () => void, signal: AbortSignal): void;
    }

    export interface PasskeyPages {
        fromWindow(window: PageWindow): PasskeyPage;

        /** The form key a form posted from this page carries now */
        formKey(document: Document): string;
    }
}

declare module 'Hryvinskyi_CustomerSignInPasskey/js/widget-config' {
    import type { Wording } from 'Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony';

    /** What the store's template hands a widget: the endpoints and the wording; nothing of the visitor */
    export interface WidgetConfig {
        readonly optionsUrl: string;
        readonly stepUrl: string;
        readonly wording: Wording;
        /** The username field of the sign-in form, which lists passkeys in its autofill; null on other pages */
        readonly usernameSelector: string | null;
    }

    export interface WidgetConfigs {
        /** Throws when the config lacks a member a widget needs */
        read(config: unknown): WidgetConfig;
    }
}

declare module 'Hryvinskyi_CustomerSignInPasskey/js/passkey-widget' {
    import type { Outcome } from 'Hryvinskyi_CustomerSignInPasskey/js/passkey-ceremony';
    import type { PasskeyPage } from 'Hryvinskyi_CustomerSignInPasskey/js/passkey-page';

    /** One widget's root on the page, held once */
    export interface WidgetFrame {
        /** Aborted when the widget is taken down */
        readonly signal: AbortSignal;

        /**
         * Shows the parts for a browser with passkeys, or the note for one without; a part wears the classes named in
         * its `data-shown-class` only while it shows
         */
        offer(supported: boolean): void;

        /** Runs the flow set by `onPress` now, as a press of the button would; nothing while one runs */
        ask(): void;

        /**
         * Runs the flow each time the person presses the widget's button, after `starting`; a press while a flow
         * runs does nothing. The flow's signal is aborted when the widget is taken down or the visitor leaves the
         * page. `stayed` is called once the press is over and the visitor is still on this page (the flow did not
         * send them on).
         */
        onPress(
            flow: (signal: AbortSignal) => Promise<Outcome>,
            starting?: () => void,
            stayed?: () => void
        ): void;

        /** Shows how a flow ended, or goes on at the page it names */
        show(outcome: Outcome): void;

        teardown(): void;
    }

    export interface WidgetFrames {
        /** Null when the root is held already or lacks its button or its message */
        frame(root: Element, page: PasskeyPage): WidgetFrame | null;
    }
}

declare module 'Hryvinskyi_CustomerSignInPasskey/js/passkey-sign-in' {
    import type { WebAuthnClient } from 'Hryvinskyi_WebAuthn/js/webauthn-client';
    import type { PasskeyPage } from 'Hryvinskyi_CustomerSignInPasskey/js/passkey-page';

    /** The ceremonies a widget asks the WebAuthn client for */
    export type Ceremonies = Pick<WebAuthnClient, 'isSupported' | 'isConditionalMediationAvailable' | 'get' | 'create'>;

    /**
     * What `x-magento-init` starts: called with the template's config and the root element. `mount` does the same
     * on a page and with a client of the caller's choosing, and returns what takes the widget down.
     */
    export interface PasskeyWidget {
        (config: unknown, root: HTMLElement): void;

        mount(config: unknown, root: Element, page: PasskeyPage, client: Ceremonies): () => void;
    }
}
