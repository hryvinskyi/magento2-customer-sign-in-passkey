<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\WebAuthn\Api\CreationOptionsBuilderInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * The options the account page hands the browser to create a passkey for the signed-in customer
 *
 * The passkeys the customer already has on this website are excluded, so a device that holds one says so instead of
 * creating a second.
 */
class RegistrationOptions
{
    /**
     * @param PasskeyAvailability $availability
     * @param PasskeyUsers $users
     * @param PasskeyStoreInterface $passkeys
     * @param CurrentStorefrontInterface $storefront
     * @param CeremonyChallenges $challenges
     * @param CreationOptionsBuilderInterface $options
     */
    public function __construct(
        private readonly PasskeyAvailability $availability,
        private readonly PasskeyUsers $users,
        private readonly PasskeyStoreInterface $passkeys,
        private readonly CurrentStorefrontInterface $storefront,
        private readonly CeremonyChallenges $challenges,
        private readonly CreationOptionsBuilderInterface $options
    ) {
    }

    /**
     * Build the creation options, with a new challenge kept for the registration
     *
     * @param int $customerId
     * @return array<string, mixed> JSON-ready, binary fields in base64url
     * @throws PasskeyRefusedException When passkeys are switched off
     * @throws LocalizedException When the customer or the store view's relying party cannot be read
     */
    public function build(int $customerId): array
    {
        $this->availability->check();

        return $this->options->build(
            $this->storefront->relyingParty(),
            $this->users->forCustomer($customerId),
            $this->challenges->issue(CeremonyPurpose::Register),
            $this->passkeys->credentialIds($customerId, $this->storefront->websiteId())
        );
    }
}
