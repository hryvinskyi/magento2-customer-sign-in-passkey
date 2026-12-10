<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Adds the passkey the browser just created to the signed-in customer's account
 *
 * The passkey is one factor, enrolled with its data in one transaction; the customer is e-mailed about it. A passkey
 * makes a second step due, so the account's first one comes with recovery codes. An enrolment the store refuses
 * keeps the refusal's own reason, which is written for the customer.
 */
class PasskeyRegistration
{
    /**
     * @param PasskeyAvailability $availability
     * @param PasskeyLabel $labels
     * @param CeremonyChallenges $challenges
     * @param NewPasskeyReader $newPasskeys
     * @param CurrentStorefrontInterface $storefront
     * @param FactorEnrolmentInterface $enrolment
     * @param PasskeyDataWriterFactory $writers
     */
    public function __construct(
        private readonly PasskeyAvailability $availability,
        private readonly PasskeyLabel $labels,
        private readonly CeremonyChallenges $challenges,
        private readonly NewPasskeyReader $newPasskeys,
        private readonly CurrentStorefrontInterface $storefront,
        private readonly FactorEnrolmentInterface $enrolment,
        private readonly PasskeyDataWriterFactory $writers
    ) {
    }

    /**
     * Add the new passkey under the name the customer gave it
     *
     * @param int $customerId
     * @param array<mixed> $credential The browser client's serialised registration
     * @param string $label
     * @return EnrolmentResultInterface
     * @throws PasskeyRefusedException When the passkey cannot be added, with the reason for the customer
     * @throws LocalizedException When the store view has no relying party
     */
    public function register(int $customerId, array $credential, string $label): EnrolmentResultInterface
    {
        $this->availability->check();
        $challenge = $this->challenges->take(CeremonyPurpose::Register);
        $label = $this->labels->normalise($label);
        $registered = $this->newPasskeys->read($credential, $challenge);
        $writer = $this->writers->create([
            'websiteId' => $this->storefront->websiteId(),
            'credential' => $registered,
        ]);
        try {
            return $this->enrolment->enrol($customerId, PasskeyMethod::CODE, $label, $writer);
        } catch (SignInRefusedException $refusal) {
            throw new PasskeyRefusedException(
                __($refusal->getRawMessage(), $refusal->getParameters()),
                false,
                $refusal
            );
        }
    }
}
