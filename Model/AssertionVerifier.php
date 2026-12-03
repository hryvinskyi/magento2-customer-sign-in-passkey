<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInPasskey\Model\Data\PresentedPasskey;
use Hryvinskyi\WebAuthn\Api\CeremonyVerifierInterface;
use Hryvinskyi\WebAuthn\Api\Exception\CeremonyFailedException;
use Magento\Framework\Exception\LocalizedException;

/**
 * Verifies a use of a passkey against the passkey this store keeps, and records its signature counter
 *
 * The device must have verified the person, signed the challenge of this ceremony for this store's relying party
 * with the passkey's key, and reported a counter that grew. A user handle the device sends must be the one of the
 * passkey's owner; a device may send none. The new counter is stored only over the counter the check started from,
 * so of two uses that read the same counter only the first counts.
 */
class AssertionVerifier
{
    /**
     * @param PasskeyStoreInterface $passkeys
     * @param UserHandleStoreInterface $handles
     * @param CurrentStorefrontInterface $storefront
     * @param CeremonyVerifierInterface $verifier
     */
    public function __construct(
        private readonly PasskeyStoreInterface $passkeys,
        private readonly UserHandleStoreInterface $handles,
        private readonly CurrentStorefrontInterface $storefront,
        private readonly CeremonyVerifierInterface $verifier
    ) {
    }

    /**
     * Verify the use and record the device's new counter
     *
     * @param PresentedPasskey $presented
     * @param string $challenge The challenge kept for the ceremony, raw bytes
     * @return void
     * @throws CeremonyFailedException When the use does not count
     * @throws LocalizedException When the store view has no relying party
     */
    public function verify(PresentedPasskey $presented, string $challenge): void
    {
        $passkey = $presented->getPasskey();
        $result = $this->verifier->verifyAssertion(
            $this->storefront->relyingParty(),
            $challenge,
            $presented->getResponse(),
            $passkey
        );
        $userHandle = $result->getUserHandle();
        if ($userHandle !== null && !$this->isHandleOf($passkey->getCustomerId(), $userHandle)) {
            throw new CeremonyFailedException();
        }
        if (!$this->passkeys->advanceSignCount(
            $passkey->getFactorId(),
            $passkey->getSignCount(),
            $result->getSignCount()
        )) {
            throw new CeremonyFailedException();
        }
    }

    /**
     * Whether a user handle is the customer's
     *
     * @param int $customerId
     * @param string $userHandle
     * @return bool
     */
    private function isHandleOf(int $customerId, string $userHandle): bool
    {
        $handle = $this->handles->find($customerId);

        return $handle !== null && hash_equals($handle, $userHandle);
    }
}
