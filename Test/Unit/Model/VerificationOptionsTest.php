<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Model;

use Hryvinskyi\CustomerSignInPasskey\Model\CeremonyChallenges;
use Hryvinskyi\CustomerSignInPasskey\Model\Data\StoredPasskey;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyNotices;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRefusedException;
use Hryvinskyi\CustomerSignInPasskey\Model\VerificationOptions;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\ChallengeGeneratorFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\ChallengeStoreFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\PasskeyStoreFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\PendingSignInFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\RequestOptionsBuilderFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\SignInFlowFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\StorefrontFake;
use PHPUnit\Framework\TestCase;

/**
 * Options to answer a second step are given only for a waiting sign-in, and offer only the waiting customer's
 * passkeys; without one of either, no challenge is issued
 */
class VerificationOptionsTest extends TestCase
{
    private const CUSTOMER_ID = 3;

    /**
     * @var ChallengeStoreFake
     */
    private ChallengeStoreFake $challenges;

    /**
     * @var PasskeyStoreFake
     */
    private PasskeyStoreFake $passkeys;

    protected function setUp(): void
    {
        $this->challenges = new ChallengeStoreFake();
        $this->passkeys = new PasskeyStoreFake();
        $this->passkeys->passkeys[] = new StoredPasskey(9, 4, 'passkey of another customer', 'PEM', 0);
    }

    public function testWithoutAWaitingSignInNoOptionsAreGivenAndTheSignInHasEnded(): void
    {
        try {
            $this->options(null)->build();
            self::fail('Options were given');
        } catch (PasskeyRefusedException $refusal) {
            self::assertTrue($refusal->hasEndedSignIn());
            self::assertSame([], $this->challenges->challenges);
        }
    }

    public function testAWaitingCustomerWithoutAPasskeyGetsNoOptions(): void
    {
        try {
            $this->options(new PendingSignInFake(self::CUSTOMER_ID))->build();
            self::fail('Options were given');
        } catch (PasskeyRefusedException $refusal) {
            self::assertFalse($refusal->hasEndedSignIn());
            self::assertSame([], $this->challenges->challenges);
        }
    }

    /**
     * Options for the session's waiting sign-in
     *
     * @param PendingSignInFake|null $pending
     * @return VerificationOptions
     */
    private function options(?PendingSignInFake $pending): VerificationOptions
    {
        return new VerificationOptions(
            new SignInFlowFake($pending),
            $this->passkeys,
            new StorefrontFake(),
            new CeremonyChallenges(new ChallengeGeneratorFake(), $this->challenges, new PasskeyNotices()),
            new RequestOptionsBuilderFake(),
            new PasskeyNotices()
        );
    }
}
