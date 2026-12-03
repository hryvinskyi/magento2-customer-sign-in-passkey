<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInPasskey\Model\CeremonyChallengeStoreInterface;
use Hryvinskyi\CustomerSignInPasskey\Model\CeremonyPurpose;

/**
 * Keeps challenges in memory, one per purpose, and never lets one expire
 */
class ChallengeStoreFake implements CeremonyChallengeStoreInterface
{
    /**
     * @var array<string, string> Challenges by purpose value
     */
    public array $challenges = [];

    /**
     * @inheritDoc
     */
    public function put(CeremonyPurpose $purpose, string $challenge): void
    {
        $this->challenges[$purpose->value] = $challenge;
    }

    /**
     * @inheritDoc
     */
    public function take(CeremonyPurpose $purpose): ?string
    {
        $challenge = $this->challenges[$purpose->value] ?? null;
        unset($this->challenges[$purpose->value]);

        return $challenge;
    }
}
