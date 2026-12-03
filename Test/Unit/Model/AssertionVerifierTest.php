<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Model;

use Hryvinskyi\CustomerSignInPasskey\Model\AssertionVerifier;
use Hryvinskyi\CustomerSignInPasskey\Model\Data\PresentedPasskey;
use Hryvinskyi\CustomerSignInPasskey\Model\Data\StoredPasskey;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\CeremonyVerifierFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\PasskeyStoreFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\StorefrontFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\UserHandleStoreFake;
use Hryvinskyi\WebAuthn\Api\Exception\CeremonyFailedException;
use Hryvinskyi\WebAuthn\Model\Data\AssertionResponse;
use Hryvinskyi\WebAuthn\Model\Data\AssertionResult;
use PHPUnit\Framework\TestCase;

/**
 * A signed use of a passkey counts only for the account the passkey belongs to, and only once for each counter value:
 * - a user handle the device sends must be the one of the passkey's owner; a device that sends none is accepted;
 * - the new counter is stored only over the counter the check started from, so a parallel use of the same counter
 *   value loses.
 */
class AssertionVerifierTest extends TestCase
{
    private const FACTOR_ID = 7;
    private const OWNER_ID = 3;
    private const STORED_COUNT = 4;
    private const NEW_COUNT = 5;

    /**
     * @var PasskeyStoreFake
     */
    private PasskeyStoreFake $passkeys;

    /**
     * @var PresentedPasskey
     */
    private PresentedPasskey $presented;

    protected function setUp(): void
    {
        $this->passkeys = new PasskeyStoreFake();
        $this->presented = new PresentedPasskey(
            new AssertionResponse('credential', '{}', 'authenticator data', 'signature', null),
            new StoredPasskey(self::FACTOR_ID, self::OWNER_ID, 'credential', 'PEM', self::STORED_COUNT)
        );
    }

    public function testAUseWithoutAUserHandleStoresTheNewCounter(): void
    {
        $this->verifier(null)->verify($this->presented, 'challenge');

        self::assertSame([[self::FACTOR_ID, self::STORED_COUNT, self::NEW_COUNT]], $this->passkeys->counterUpdates);
    }

    public function testAUseCarryingTheUserHandleOfAnotherAccountIsRefused(): void
    {
        try {
            $this->verifier('handle-of-someone-else')->verify($this->presented, 'challenge');
            self::fail('The use was accepted');
        } catch (CeremonyFailedException) {
            self::assertSame([], $this->passkeys->counterUpdates, 'A refused use stores no counter');
        }
    }

    public function testAUseWhoseCounterAnotherUseAlreadyMovedIsRefused(): void
    {
        $this->passkeys->counterUnchanged = false;

        $this->expectException(CeremonyFailedException::class);

        $this->verifier('handle-of-the-owner')->verify($this->presented, 'challenge');
    }

    /**
     * A verifier over a device that answers with the user handle given
     *
     * @param string|null $userHandle
     * @return AssertionVerifier
     */
    private function verifier(?string $userHandle): AssertionVerifier
    {
        return new AssertionVerifier(
            $this->passkeys,
            new UserHandleStoreFake([self::OWNER_ID => 'handle-of-the-owner']),
            new StorefrontFake(),
            new CeremonyVerifierFake(new AssertionResult('credential', self::NEW_COUNT, true, $userHandle))
        );
    }
}
