<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\RefusalNoticesInterface;
use Hryvinskyi\WebAuthn\Api\RequestOptionsBuilderInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * The options the second-step page hands the browser to answer the waiting sign-in with a passkey
 *
 * They name only the waiting customer's passkeys on this website, so the device offers no other account's. Without a
 * waiting sign-in, or without such a passkey, no options are given and no challenge is kept. A waiting sign-in that
 * took too long or used up its entries is refused with that reason, in the storefront's words for it.
 */
class VerificationOptions
{
    /**
     * @param SignInFlowInterface $flow
     * @param PasskeyStoreInterface $passkeys
     * @param CurrentStorefrontInterface $storefront
     * @param CeremonyChallenges $challenges
     * @param RequestOptionsBuilderInterface $options
     * @param PasskeyNotices $notices
     * @param RefusalNoticesInterface $refusals
     */
    public function __construct(
        private readonly SignInFlowInterface $flow,
        private readonly PasskeyStoreInterface $passkeys,
        private readonly CurrentStorefrontInterface $storefront,
        private readonly CeremonyChallenges $challenges,
        private readonly RequestOptionsBuilderInterface $options,
        private readonly PasskeyNotices $notices,
        private readonly RefusalNoticesInterface $refusals
    ) {
    }

    /**
     * Build the request options, with a new challenge kept for the second step
     *
     * @return array<string, mixed> JSON-ready, binary fields in base64url
     * @throws PasskeyRefusedException When no sign-in waits, or the waiting customer has no passkey here
     * @throws LocalizedException When the store view has no relying party
     */
    public function build(): array
    {
        $pending = $this->flow->pending();
        if ($pending === null) {
            $endedBy = $this->flow->pendingEndedBy();
            throw new PasskeyRefusedException(
                $endedBy === null ? $this->notices->signInEnded() : $this->refusals->refusal($endedBy),
                true
            );
        }
        $credentialIds = $this->passkeys->credentialIds($pending->getCustomerId(), $this->storefront->websiteId());
        if ($credentialIds === []) {
            throw new PasskeyRefusedException($this->notices->noPasskeyForThisSignIn());
        }

        return $this->options->build(
            $this->storefront->relyingParty(),
            $this->challenges->issue(CeremonyPurpose::Verify),
            $credentialIds
        );
    }
}
