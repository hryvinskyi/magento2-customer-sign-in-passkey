<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Integration\Model;

use Hryvinskyi\CustomerSignIn\Model\FactorEnrolment;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorChangeListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyDataWriter;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyMethod;
use Hryvinskyi\WebAuthn\Model\Data\RegisteredCredential;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Model\AbstractModel;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The people told that a passkey was removed learn its provider, although the removal deletes the passkey's row with
 * its factor: the store's details providers, the passkey's among them, are read before the delete
 */
#[DbIsolation(true)]
class RemovedPasskeyDetailsTest extends TestCase
{
    /**
     * Bitwarden's authenticator model, which the package lists
     */
    private const BITWARDEN = 'd548826e79b4db40a3d811116f7e8349';

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheRemovalIsToldWithThePasskeyProvider(): void
    {
        $objects = Bootstrap::getObjectManager();
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        self::assertInstanceOf(AbstractModel::class, $customer);
        $customerId = $customer->getId();
        self::assertIsNumeric($customerId);
        $customerId = (int) $customerId;
        $listener = new class implements FactorChangeListenerInterface {
            /** @var list<array<string, string>> */
            public array $removed = [];

            public function added(FactorInterface $factor, array $details): void
            {
            }

            public function removed(FactorInterface $factor, RemovalActor $actor, array $details): void
            {
                $this->removed[] = $details;
            }

            public function recoveryCodeUsed(int $customerId): void
            {
            }
        };
        $enrolment = $objects->create(FactorEnrolment::class, ['listeners' => $listener]);
        self::assertInstanceOf(FactorEnrolment::class, $enrolment);
        $credential = $objects->create(RegisteredCredential::class, [
            'credentialId' => random_bytes(16),
            'publicKeyPem' => 'not read by this test',
            'signCount' => 0,
            'aaguid' => self::BITWARDEN,
            'transports' => [],
            'userVerified' => true,
        ]);
        self::assertInstanceOf(RegisteredCredential::class, $credential);
        $writer = $objects->create(PasskeyDataWriter::class, ['websiteId' => 1, 'credential' => $credential]);
        self::assertInstanceOf(PasskeyDataWriter::class, $writer);
        $factorId = $enrolment->enrol($customerId, PasskeyMethod::CODE, 'My laptop', $writer)
            ->getFactor()
            ->getFactorId();

        $enrolment->remove($customerId, $factorId, RemovalActor::Customer);

        self::assertSame([['Passkey provider' => 'Bitwarden']], $listener->removed);
    }
}
