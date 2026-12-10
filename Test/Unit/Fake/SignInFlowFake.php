<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;

/**
 * A session whose waiting sign-in, or why it ended, the test sets; it never runs a first step
 */
class SignInFlowFake implements SignInFlowInterface
{
    /**
     * @param PendingSignInInterface|null $pending
     * @param RefusalReason|null $endedBy
     */
    public function __construct(
        public ?PendingSignInInterface $pending = null,
        public ?RefusalReason $endedBy = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function completeFirstStep(int $customerId, string $methodCode): SignInOutcomeInterface
    {
        throw new \LogicException('No first step runs in this test.');
    }

    /**
     * @inheritDoc
     */
    public function pending(): ?PendingSignInInterface
    {
        return $this->pending;
    }

    /**
     * @inheritDoc
     */
    public function pendingEndedBy(): ?RefusalReason
    {
        return $this->endedBy;
    }

    /**
     * @inheritDoc
     */
    public function cancelPending(): void
    {
        $this->pending = null;
    }
}
