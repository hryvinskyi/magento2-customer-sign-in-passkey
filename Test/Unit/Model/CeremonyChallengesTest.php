<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Model;

use Hryvinskyi\CustomerSignInPasskey\Model\CeremonyChallenges;
use Hryvinskyi\CustomerSignInPasskey\Model\CeremonyPurpose;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyNotices;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRefusedException;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\ChallengeGeneratorFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\ChallengeStoreFake;
use PHPUnit\Framework\TestCase;

/**
 * A ceremony is finished only against the challenge its options were given
 */
class CeremonyChallengesTest extends TestCase
{
    public function testACeremonyWhoseChallengeIsGoneIsRefused(): void
    {
        $challenges = new CeremonyChallenges(
            new ChallengeGeneratorFake(),
            new ChallengeStoreFake(),
            new PasskeyNotices()
        );

        $this->expectException(PasskeyRefusedException::class);

        $challenges->take(CeremonyPurpose::SignIn);
    }
}
