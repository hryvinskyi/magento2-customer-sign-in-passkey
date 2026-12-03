<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterface;

/**
 * A password sign-in of one customer that waits for its second step
 */
class PendingSignInFake implements PendingSignInInterface
{
    /**
     * @param int $customerId
     */
    public function __construct(private readonly int $customerId)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    /**
     * @inheritDoc
     */
    public function getWebsiteId(): int
    {
        return StorefrontFake::WEBSITE_ID;
    }

    /**
     * @inheritDoc
     */
    public function getFirstMethodCode(): string
    {
        return 'password';
    }

    /**
     * @inheritDoc
     */
    public function getStartedAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC'));
    }

    /**
     * @inheritDoc
     */
    public function getAttemptsLeft(): int
    {
        return 5;
    }

    /**
     * @inheritDoc
     */
    public function getFailedAttempts(): int
    {
        return 0;
    }

    /**
     * @inheritDoc
     */
    public function getVerificationFactors(): array
    {
        return [];
    }
}
