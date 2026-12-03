<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationGateInterface;
use Hryvinskyi\WebAuthn\Api\Exception\CeremonyFailedException;

/**
 * Answers the second step of the waiting sign-in with a passkey
 *
 * The verification gate decides whether the passkey may answer: it must be the waiting customer's, and the waiting
 * sign-in must have an entry left. A use that does not verify counts as a wrong entry. A switched-off passkey method
 * still answers, for the customers who have a passkey.
 */
class PasskeyVerification
{
    /**
     * @param CeremonyChallenges $challenges
     * @param PresentedPasskeyReader $reader
     * @param AssertionVerifier $assertions
     * @param VerificationGateInterface $gate
     */
    public function __construct(
        private readonly CeremonyChallenges $challenges,
        private readonly PresentedPasskeyReader $reader,
        private readonly AssertionVerifier $assertions,
        private readonly VerificationGateInterface $gate
    ) {
    }

    /**
     * Answer the second step with the use of a passkey the browser sent
     *
     * @param array<mixed> $credential The browser client's serialised assertion
     * @return SignInOutcomeInterface
     * @throws PasskeyRefusedException When the challenge is gone, or the answer names no passkey of the website
     */
    public function verify(array $credential): SignInOutcomeInterface
    {
        $challenge = $this->challenges->take(CeremonyPurpose::Verify);
        $presented = $this->reader->read($credential);

        return $this->gate->verify(
            $presented->getPasskey()->getFactorId(),
            function () use ($presented, $challenge): bool {
                try {
                    $this->assertions->verify($presented, $challenge);
                } catch (CeremonyFailedException) {
                    return false;
                }

                return true;
            }
        );
    }
}
