<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInPasskey\Test\Integration\Fixture\PasskeyStorefrontTestCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * A passkey answers the second step of a password sign-in: the waiting sign-in offers the customer's passkey, and the
 * device's answer opens the session
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class VerifyWithPasskeyTest extends PasskeyStorefrontTestCase
{
    #[Config('web/secure/base_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('web/secure/base_link_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAPasskeyFinishesAPasswordSignInThatWaitsForItsSecondStep(): void
    {
        $customerId = $this->fixtureId('customer');
        $device = $this->device();
        $this->registerPasskey($customerId, $device);
        $this->enrolSecondStep($customerId);
        $this->signInWithPassword($this->fixtureEmail('customer'));
        self::assertStringContainsString('customersignin/verify', $this->location());
        self::assertNull($this->signedInCustomerId(), 'The password alone opens no session');
        $this->nextRequest();

        $this->postForm('customersignin/passkey/verifyOptions');
        $options = $this->json()['options'] ?? null;
        self::assertIsArray($options);
        self::assertSame(
            [rtrim(strtr(base64_encode($device->getCredentialId()), '+/', '-_'), '=')],
            array_column(is_array($options['allowCredentials'] ?? null) ? $options['allowCredentials'] : [], 'id'),
            'The waiting sign-in offers the customer\'s passkey'
        );
        $this->nextRequest();
        $this->postCredential('customersignin/passkey/verify', $device->get($options));

        self::assertTrue($this->json()['ok'] ?? null);
        self::assertSame($customerId, $this->signedInCustomerId());
    }
}
