<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model\Data;

use Hryvinskyi\WebAuthn\Api\Data\StoredCredentialInterface;

/**
 * A customer's passkey as this store keeps it: the factor it belongs to, and what a use of it is verified against
 */
class StoredPasskey implements StoredCredentialInterface
{
    /**
     * @param int $factorId
     * @param int $customerId
     * @param string $credentialId Raw bytes
     * @param string $publicKeyPem
     * @param int $signCount
     */
    public function __construct(
        private readonly int $factorId,
        private readonly int $customerId,
        private readonly string $credentialId,
        private readonly string $publicKeyPem,
        private readonly int $signCount
    ) {
    }

    /**
     * The id of the factor the passkey is
     *
     * @return int
     */
    public function getFactorId(): int
    {
        return $this->factorId;
    }

    /**
     * The id of the customer the passkey belongs to
     *
     * @return int
     */
    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    /**
     * @inheritDoc
     */
    public function getCredentialId(): string
    {
        return $this->credentialId;
    }

    /**
     * @inheritDoc
     */
    public function getPublicKeyPem(): string
    {
        return $this->publicKeyPem;
    }

    /**
     * @inheritDoc
     */
    public function getSignCount(): int
    {
        return $this->signCount;
    }
}
