<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\WebAuthn\Api\RequestOptionsBuilderInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * The options the sign-in page hands the browser to sign in with a passkey, no address typed
 *
 * They name no passkey, so the device offers every passkey it holds for this store.
 */
class SignInOptions
{
    /**
     * @param PasskeyAvailability $availability
     * @param SignInOptionsThrottle $throttle
     * @param CeremonyChallenges $challenges
     * @param RequestOptionsBuilderInterface $options
     * @param CurrentStorefrontInterface $storefront
     * @param PasskeyNotices $notices
     */
    public function __construct(
        private readonly PasskeyAvailability $availability,
        private readonly SignInOptionsThrottle $throttle,
        private readonly CeremonyChallenges $challenges,
        private readonly RequestOptionsBuilderInterface $options,
        private readonly CurrentStorefrontInterface $storefront,
        private readonly PasskeyNotices $notices
    ) {
    }

    /**
     * Build the request options, with a new challenge kept for the sign-in
     *
     * @return array<string, mixed> JSON-ready, binary fields in base64url
     * @throws PasskeyRefusedException When passkeys are switched off, or the client asked too often
     * @throws LocalizedException When the store view has no relying party
     */
    public function build(): array
    {
        $this->availability->check();
        if (!$this->throttle->allows()) {
            throw new PasskeyRefusedException($this->notices->tooManyRequests());
        }

        return $this->options->build(
            $this->storefront->relyingParty(),
            $this->challenges->issue(CeremonyPurpose::SignIn),
            []
        );
    }
}
