<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

/**
 * What a passkey ceremony is for
 *
 * The set is closed: each purpose keeps its own challenge, so options asked for one ceremony never finish another.
 */
enum CeremonyPurpose: string
{
    /**
     * Signing in with a passkey as the first step, without an address typed
     */
    case SignIn = 'sign_in';

    /**
     * Answering the second step of a waiting sign-in with a passkey
     */
    case Verify = 'verify';

    /**
     * Adding a passkey to the signed-in customer's account
     */
    case Register = 'register';
}
