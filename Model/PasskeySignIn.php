<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\WebAuthn\Api\Exception\CeremonyFailedException;
use Magento\Framework\Exception\LocalizedException;

/**
 * Signs a customer in with a passkey as the first step
 *
 * The passkey names its owner, so no address is typed. A passkey answers a second step too, so a verified use
 * finishes the sign-in even for a customer whose account has a second step.
 */
class PasskeySignIn
{
    /**
     * @param PasskeyAvailability $availability
     * @param CeremonyChallenges $challenges
     * @param PresentedPasskeyReader $reader
     * @param AssertionVerifier $assertions
     * @param FactorEnrolmentInterface $enrolment
     * @param SignInFlowInterface $flow
     * @param PasskeyNotices $notices
     */
    public function __construct(
        private readonly PasskeyAvailability $availability,
        private readonly CeremonyChallenges $challenges,
        private readonly PresentedPasskeyReader $reader,
        private readonly AssertionVerifier $assertions,
        private readonly FactorEnrolmentInterface $enrolment,
        private readonly SignInFlowInterface $flow,
        private readonly PasskeyNotices $notices
    ) {
    }

    /**
     * Sign in with the use of a passkey the browser sent
     *
     * @param array<mixed> $credential The browser client's serialised assertion
     * @return SignInOutcomeInterface
     * @throws PasskeyRefusedException When passkeys are switched off, the challenge is gone, or the use does not count
     * @throws LocalizedException When the store view has no relying party
     */
    public function signIn(array $credential): SignInOutcomeInterface
    {
        $this->availability->check();
        $challenge = $this->challenges->take(CeremonyPurpose::SignIn);
        $presented = $this->reader->read($credential);
        try {
            $this->assertions->verify($presented, $challenge);
        } catch (CeremonyFailedException $failure) {
            throw new PasskeyRefusedException($this->notices->notVerified(), false, $failure);
        }
        $passkey = $presented->getPasskey();
        $this->enrolment->markUsed($passkey->getFactorId());

        return $this->flow->completeFirstStep($passkey->getCustomerId(), PasskeyMethod::CODE);
    }
}
