<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

/**
 * Keeps the challenge of a passkey ceremony between the options the browser asked for and its answer
 *
 * One challenge per purpose; a new one replaces the older one of the same purpose. A challenge is given back once, and
 * only within five minutes of being kept.
 */
interface CeremonyChallengeStoreInterface
{
    /**
     * Keep a challenge for a purpose, from now
     *
     * @param CeremonyPurpose $purpose
     * @param string $challenge Raw bytes
     * @return void
     */
    public function put(CeremonyPurpose $purpose, string $challenge): void;

    /**
     * Give back the challenge kept for a purpose, and forget it
     *
     * @param CeremonyPurpose $purpose
     * @return string|null Raw bytes; null when none is kept or it is older than five minutes
     */
    public function take(CeremonyPurpose $purpose): ?string;
}
