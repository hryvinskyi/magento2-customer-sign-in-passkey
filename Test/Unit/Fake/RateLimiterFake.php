<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\RateLimit\Api\Data\RateLimitDecisionInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;
use Hryvinskyi\RateLimit\Model\Data\RateLimitDecision;

/**
 * Grants as many as the test leaves, and remembers the rule and the subject of every request
 */
class RateLimiterFake implements RuleRateLimiterInterface
{
    /**
     * @var list<array{RateLimitRuleInterface, string, int}> Rule, subject and amount of every request
     */
    public array $requests = [];

    /**
     * @param int $left How many more the limiter grants
     */
    public function __construct(public int $left)
    {
    }

    /**
     * @inheritDoc
     */
    public function consume(
        RateLimitRuleInterface $rule,
        string $subject,
        int $requested = 1
    ): RateLimitDecisionInterface {
        $this->requests[] = [$rule, $subject, $requested];
        $granted = min($requested, $this->left);
        $this->left -= $granted;

        return new RateLimitDecision($granted, $this->left, $this->left === 0 ? 60 : 0);
    }
}
