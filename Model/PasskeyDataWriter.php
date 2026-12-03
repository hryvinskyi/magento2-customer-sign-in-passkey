<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\WebAuthn\Api\Data\RegisteredCredentialInterface;

/**
 * Keeps a verified new passkey as the data of the factor being enrolled, on the website it was added on
 */
class PasskeyDataWriter implements FactorDataWriterInterface
{
    /**
     * @param PasskeyStoreInterface $passkeys
     * @param int $websiteId
     * @param RegisteredCredentialInterface $credential
     */
    public function __construct(
        private readonly PasskeyStoreInterface $passkeys,
        private readonly int $websiteId,
        private readonly RegisteredCredentialInterface $credential
    ) {
    }

    /**
     * @inheritDoc
     */
    public function write(FactorInterface $factor): void
    {
        $this->passkeys->add($factor->getFactorId(), $this->websiteId, $this->credential);
    }
}
