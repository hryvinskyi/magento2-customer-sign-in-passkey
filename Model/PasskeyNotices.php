<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Magento\Framework\Phrase;

/**
 * Every sentence and name of the passkey method, in the words a person reads
 */
class PasskeyNotices
{
    /**
     * The name of the method, and the name a passkey gets when the customer gives it none
     *
     * @return Phrase
     */
    public function passkey(): Phrase
    {
        return __('Passkey');
    }

    /**
     * That passkeys are switched off where the request was made
     *
     * @return Phrase
     */
    public function notAvailable(): Phrase
    {
        return __('Passkey sign-in is not available.');
    }

    /**
     * That the visitor's network asked for passkey sign-in too often
     *
     * @return Phrase
     */
    public function tooManyRequests(): Phrase
    {
        return __('Too many passkey sign-ins were started from your network. Try again later.');
    }

    /**
     * That the challenge of the ceremony was used or expired
     *
     * @return Phrase
     */
    public function requestExpired(): Phrase
    {
        return __('The passkey request has expired. Try again.');
    }

    /**
     * That no passkey of this store has the id the device sent
     *
     * @return Phrase
     */
    public function notRegistered(): Phrase
    {
        return __('This passkey is not registered with this store.');
    }

    /**
     * That what the device sent could not be verified
     *
     * @return Phrase
     */
    public function notVerified(): Phrase
    {
        return __('The passkey could not be verified.');
    }

    /**
     * That the passkey the device created is one this store already has
     *
     * @return Phrase
     */
    public function alreadyRegistered(): Phrase
    {
        return __('This passkey is already registered.');
    }

    /**
     * That the name given to a passkey is too long
     *
     * @param int $maxLength
     * @return Phrase
     */
    public function nameTooLong(int $maxLength): Phrase
    {
        return __('The name of a passkey can be at most %1 characters long.', $maxLength);
    }

    /**
     * That the waiting sign-in a passkey was to finish has ended
     *
     * @return Phrase
     */
    public function signInEnded(): Phrase
    {
        return __('Your sign-in has ended. Sign in again.');
    }

    /**
     * That the waiting customer has no passkey for this store
     *
     * @return Phrase
     */
    public function noPasskeyForThisSignIn(): Phrase
    {
        return __('You have no passkey for this store. Finish signing in another way.');
    }

    /**
     * That the request did not carry the form key of the visitor's session
     *
     * @return Phrase
     */
    public function pageExpired(): Phrase
    {
        return __('This page has expired. Reload it and try again.');
    }

    /**
     * That the browser could not use a passkey, for a failure the store's answer does not name
     *
     * @return Phrase
     */
    public function notUsable(): Phrase
    {
        return __('The passkey could not be used. Try again or sign in another way.');
    }

    /**
     * That the visitor's browser has no passkeys
     *
     * @return Phrase
     */
    public function browserUnsupported(): Phrase
    {
        return __('This browser cannot use passkeys.');
    }

    /**
     * That a passkey was added to the customer's account
     *
     * @return Phrase
     */
    public function added(): Phrase
    {
        return __('The passkey was added.');
    }
}
