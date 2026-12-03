<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInPasskey\Test\Integration\Fixture\PasskeyStorefrontTestCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * Signing in with a passkey from the sign-in page, without typing an address:
 * - a passkey verified on the device signs its owner in with no second step, even when the account has one;
 * - a passkey its owner removed signs nobody in;
 * - a device whose signature counter did not grow since the last sign-in signs nobody in;
 * - where passkeys are switched off the sign-in page gets no options;
 * - a request without the session's form key is refused, a page script's included.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class SignInWithPasskeyTest extends PasskeyStorefrontTestCase
{
    #[Config('web/secure/base_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('web/secure/base_link_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAPasskeySignsInACustomerWhoHasASecondStepWithoutOne(): void
    {
        $customerId = $this->fixtureId('customer');
        $device = $this->device();
        $this->registerPasskey($customerId, $device);
        $this->enrolSecondStep($customerId);

        $this->signInWithPasskey($device);

        self::assertTrue($this->json()['ok'] ?? null);
        self::assertSame($customerId, $this->signedInCustomerId());
        self::assertNull($this->object(SignInFlowInterface::class)->pending(), 'No second step waits');
    }

    #[Config('web/secure/base_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('web/secure/base_link_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAPasskeyItsOwnerRemovedSignsNobodyIn(): void
    {
        $customerId = $this->fixtureId('customer');
        $device = $this->device();
        $this->registerPasskey($customerId, $device);
        $this->signedInMinutesAgo($customerId, 1);
        $this->postForm('customersignin/security/remove', [
            'factor_id' => (string)$this->factorsOf($customerId, 'passkey')[0]->getFactorId(),
        ]);
        self::assertSame([], $this->factorsOf($customerId, 'passkey'), 'The owner removed the passkey');
        $this->session()->logout();
        $this->nextRequest();

        $this->signInWithPasskey($device);

        self::assertSame(
            ['ok' => false, 'message' => 'This passkey is not registered with this store.'],
            $this->json()
        );
        self::assertNull($this->signedInCustomerId());
    }

    #[Config('web/secure/base_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('web/secure/base_link_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testADeviceWhoseCounterDidNotGrowSignsNobodyIn(): void
    {
        $customerId = $this->fixtureId('customer');
        $device = $this->device();
        $this->registerPasskey($customerId, $device);
        $device->setCounter(5);
        $this->signInWithPasskey($device);
        self::assertSame($customerId, $this->signedInCustomerId(), 'The first use with counter 5 signs in');
        $this->session()->logout();
        $this->nextRequest();

        $this->signInWithPasskey($device);

        self::assertFalse($this->json()['ok'] ?? null);
        self::assertNull($this->signedInCustomerId());
    }

    #[Config('customer_sign_in/passkey/enabled', '0', ScopeInterface::SCOPE_WEBSITE, 'base')]
    public function testWherePasskeysAreSwitchedOffTheSignInPageGetsNoOptions(): void
    {
        $this->postForm('customersignin/passkey/signInOptions');

        self::assertSame(['ok' => false, 'message' => 'Passkey sign-in is not available.'], $this->json());
    }

    public function testARequestWithoutTheSessionsFormKeyIsRefusedEvenFromAPageScript(): void
    {
        $this->asPageScript();
        $this->postForm('customersignin/passkey/signInOptions', ['form_key' => 'not-the-sessions-key']);

        $answer = $this->json();
        self::assertFalse($answer['ok'] ?? null);
        self::assertArrayNotHasKey('options', $answer);
    }
}
