<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

/**
 * Whether passkey sign-in and new passkeys are switched on for the request's website
 *
 * A passkey that answers the second step of a waiting sign-in is not asked: a switched-off method still works for the
 * customers who have it.
 */
class PasskeyAvailability
{
    /**
     * @param PasskeySettingsInterface $settings
     * @param CurrentStorefrontInterface $storefront
     * @param PasskeyNotices $notices
     */
    public function __construct(
        private readonly PasskeySettingsInterface $settings,
        private readonly CurrentStorefrontInterface $storefront,
        private readonly PasskeyNotices $notices
    ) {
    }

    /**
     * Whether passkeys are switched on for the request's website: only then are their buttons and section shown
     *
     * @return bool
     */
    public function isOffered(): bool
    {
        return $this->settings->isEnabled($this->storefront->websiteId());
    }

    /**
     * Refuse when passkeys are switched off for the request's website
     *
     * @return void
     * @throws PasskeyRefusedException
     */
    public function check(): void
    {
        if (!$this->isOffered()) {
            throw new PasskeyRefusedException($this->notices->notAvailable());
        }
    }
}
