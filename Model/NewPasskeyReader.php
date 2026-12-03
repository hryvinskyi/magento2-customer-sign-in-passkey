<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\WebAuthn\Api\CeremonyVerifierInterface;
use Hryvinskyi\WebAuthn\Api\Data\RegisteredCredentialInterface;
use Hryvinskyi\WebAuthn\Api\Exception\CeremonyFailedException;
use Hryvinskyi\WebAuthn\Api\ResponseParserInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Reads a passkey the browser just created, and verifies it is one the request's website can take
 *
 * The device must have verified the person and signed the challenge of this ceremony for this store's relying party,
 * and the website must not have the passkey already.
 */
class NewPasskeyReader
{
    /**
     * @param ResponseParserInterface $parser
     * @param CeremonyVerifierInterface $verifier
     * @param PasskeyStoreInterface $passkeys
     * @param CurrentStorefrontInterface $storefront
     * @param PasskeyNotices $notices
     */
    public function __construct(
        private readonly ResponseParserInterface $parser,
        private readonly CeremonyVerifierInterface $verifier,
        private readonly PasskeyStoreInterface $passkeys,
        private readonly CurrentStorefrontInterface $storefront,
        private readonly PasskeyNotices $notices
    ) {
    }

    /**
     * Read and verify the new passkey
     *
     * @param array<mixed> $credential The browser client's serialised registration
     * @param string $challenge The challenge kept for the ceremony, raw bytes
     * @return RegisteredCredentialInterface
     * @throws PasskeyRefusedException When it does not verify, or the website already has it
     * @throws LocalizedException When the store view has no relying party
     */
    public function read(array $credential, string $challenge): RegisteredCredentialInterface
    {
        try {
            $registered = $this->verifier->verifyRegistration(
                $this->storefront->relyingParty(),
                $challenge,
                $this->parser->registration($credential)
            );
        } catch (CeremonyFailedException $failure) {
            throw new PasskeyRefusedException($this->notices->notVerified(), false, $failure);
        }
        if ($this->passkeys->find($registered->getCredentialId(), $this->storefront->websiteId()) !== null) {
            throw new PasskeyRefusedException($this->notices->alreadyRegistered());
        }

        return $registered;
    }
}
