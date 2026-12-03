<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\WebAuthn\Api\ChallengeGeneratorInterface;

/**
 * Draws the same challenge every time
 */
class ChallengeGeneratorFake implements ChallengeGeneratorInterface
{
    public const CHALLENGE = 'fixed-challenge-of-thirty-two-by';

    /**
     * @inheritDoc
     */
    public function generate(): string
    {
        return self::CHALLENGE;
    }
}
