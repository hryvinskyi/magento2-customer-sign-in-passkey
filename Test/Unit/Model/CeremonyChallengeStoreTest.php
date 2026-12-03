<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Model;

use Hryvinskyi\CustomerSignInPasskey\Model\CeremonyChallengeStore;
use Hryvinskyi\CustomerSignInPasskey\Model\CeremonyPurpose;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\ClockFake;
use Magento\Framework\Session\SessionManagerInterface;
use Magento\Framework\Session\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A ceremony's challenge is given back once, for five minutes, and each kind of ceremony keeps its own
 */
class CeremonyChallengeStoreTest extends TestCase
{
    /**
     * @var ClockFake
     */
    private ClockFake $clock;

    /**
     * @var CeremonyChallengeStore
     */
    private CeremonyChallengeStore $store;

    /**
     * @var string
     */
    private string $challenge;

    protected function setUp(): void
    {
        $this->clock = new ClockFake(new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')));
        $this->store = new CeremonyChallengeStore(
            $this->createStub(SessionManagerInterface::class),
            new Storage('customer'),
            $this->clock
        );
        $this->challenge = random_bytes(32);
    }

    public function testAChallengeIsGivenBackOnce(): void
    {
        $this->store->put(CeremonyPurpose::SignIn, $this->challenge);

        self::assertSame($this->challenge, $this->store->take(CeremonyPurpose::SignIn));
        self::assertNull($this->store->take(CeremonyPurpose::SignIn));
    }

    /**
     * @param int $age
     * @param bool $given
     * @return void
     */
    #[DataProvider('ages')]
    public function testAChallengeLivesFiveMinutes(int $age, bool $given): void
    {
        $this->store->put(CeremonyPurpose::Verify, $this->challenge);
        $this->clock->advance($age);

        self::assertSame($given ? $this->challenge : null, $this->store->take(CeremonyPurpose::Verify));
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function ages(): array
    {
        return [
            'the last second of its five minutes' => [300, true],
            'one second later' => [301, false],
        ];
    }

    public function testEachKindOfCeremonyKeepsItsOwnChallenge(): void
    {
        $registration = random_bytes(32);
        $this->store->put(CeremonyPurpose::SignIn, $this->challenge);
        $this->store->put(CeremonyPurpose::Register, $registration);

        self::assertSame($registration, $this->store->take(CeremonyPurpose::Register));
        self::assertSame($this->challenge, $this->store->take(CeremonyPurpose::SignIn));
    }
}
