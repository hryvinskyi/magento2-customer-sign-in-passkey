<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInPasskey\Model\Data\PresentedPasskey;
use Hryvinskyi\CustomerSignInPasskey\Model\Data\PresentedPasskeyFactory;
use Hryvinskyi\WebAuthn\Api\Exception\CeremonyFailedException;
use Hryvinskyi\WebAuthn\Api\ResponseParserInterface;

/**
 * Reads the use of a passkey the browser sent, and finds the passkey of the request's website it names
 */
class PresentedPasskeyReader
{
    /**
     * @param ResponseParserInterface $parser
     * @param PasskeyStoreInterface $passkeys
     * @param CurrentStorefrontInterface $storefront
     * @param PresentedPasskeyFactory $presented
     * @param PasskeyNotices $notices
     */
    public function __construct(
        private readonly ResponseParserInterface $parser,
        private readonly PasskeyStoreInterface $passkeys,
        private readonly CurrentStorefrontInterface $storefront,
        private readonly PresentedPasskeyFactory $presented,
        private readonly PasskeyNotices $notices
    ) {
    }

    /**
     * Read the browser's answer
     *
     * @param array<mixed> $credential The browser client's serialised assertion
     * @return PresentedPasskey
     * @throws PasskeyRefusedException When the answer has another shape, or names no passkey of the website
     */
    public function read(array $credential): PresentedPasskey
    {
        try {
            $response = $this->parser->assertion($credential);
        } catch (CeremonyFailedException $malformed) {
            throw new PasskeyRefusedException($this->notices->notVerified(), false, $malformed);
        }
        $passkey = $this->passkeys->find($response->getCredentialId(), $this->storefront->websiteId());
        if ($passkey === null) {
            throw new PasskeyRefusedException($this->notices->notRegistered());
        }

        return $this->presented->create(['response' => $response, 'passkey' => $passkey]);
    }
}
