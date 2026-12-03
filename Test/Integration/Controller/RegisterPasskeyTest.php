<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\NewRecoveryCodesFlashInterface;
use Hryvinskyi\CustomerSignInPasskey\Test\Integration\Fixture\PasskeyStorefrontTestCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * Adding a passkey from the account:
 * - a customer who signed in recently adds a passkey with a name, and is told by e-mail;
 * - the first passkey turns the second step on: its recovery codes are shown once, and a password alone no longer
 *   signs in;
 * - a passkey the account already has is not added a second time;
 * - a customer whose sign-in is not recent is signed out and sent to sign in again, and gets no options.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class RegisterPasskeyTest extends PasskeyStorefrontTestCase
{
    #[Config('web/secure/base_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('web/secure/base_link_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testARecentlySignedInCustomerAddsANamedPasskeyAndIsToldByEmail(): void
    {
        $customerId = $this->fixtureId('customer');
        $email = $this->fixtureEmail('customer');
        $this->signedInMinutesAgo($customerId, 1);

        $this->postForm('customersignin/passkey/registerOptions');
        $options = $this->json()['options'] ?? null;
        self::assertIsArray($options);
        $this->nextRequest();
        $this->postCredential(
            'customersignin/passkey/register',
            $this->device()->create($options),
            ['label' => 'Work laptop']
        );

        $answer = $this->json();
        self::assertTrue($answer['ok'] ?? null);
        self::assertIsString($answer['redirectUrl'] ?? null);
        self::assertStringContainsString('customersignin/security', $answer['redirectUrl']);
        $passkeys = $this->factorsOf($customerId, 'passkey');
        self::assertCount(1, $passkeys);
        self::assertSame('Work laptop', $passkeys[0]->getLabel());
        $mails = $this->mails->textsTo($email);
        self::assertCount(1, $mails);
        self::assertStringContainsString('A sign-in method was added to your account', $mails[0]);
        self::assertStringContainsString('Passkey', $mails[0]);
    }

    #[Config('web/secure/base_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('web/secure/base_link_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAFirstPasskeyTurnsTheSecondStepOnWithItsRecoveryCodesShownOnce(): void
    {
        $customerId = $this->fixtureId('customer');
        $this->signedInMinutesAgo($customerId, 1);

        $this->postForm('customersignin/passkey/registerOptions');
        $options = $this->json()['options'] ?? null;
        self::assertIsArray($options);
        $this->nextRequest();
        $this->postCredential('customersignin/passkey/register', $this->device()->create($options));

        self::assertTrue($this->json()['ok'] ?? null);
        self::assertCount(10, $this->object(NewRecoveryCodesFlashInterface::class)->take());
        self::assertTrue($this->object(CustomerFactorsInterface::class)->requiresVerification($customerId));

        $this->session()->logout();
        $this->nextRequest();
        $this->signInWithPassword($this->fixtureEmail('customer'));

        self::assertNull($this->signedInCustomerId(), 'A password alone no longer signs in');
        self::assertStringContainsString('customersignin/verify', $this->location());
    }

    #[Config('web/secure/base_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('web/secure/base_link_url', self::ORIGIN . '/', ScopeInterface::SCOPE_STORE, 'default')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAPasskeyTheAccountAlreadyHasIsNotAddedAgain(): void
    {
        $customerId = $this->fixtureId('customer');
        $device = $this->device();
        $this->registerPasskey($customerId, $device);
        $this->signedInMinutesAgo($customerId, 1);

        $this->postForm('customersignin/passkey/registerOptions');
        $options = $this->json()['options'] ?? null;
        self::assertIsArray($options);
        $this->nextRequest();
        $this->postCredential('customersignin/passkey/register', $device->create($options), ['label' => 'Again']);

        self::assertSame(['ok' => false, 'message' => 'This passkey is already registered.'], $this->json());
        self::assertCount(1, $this->factorsOf($customerId, 'passkey'));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACustomerWhoseSignInIsNotRecentIsSentToSignInAgain(): void
    {
        $this->signedInMinutesAgo($this->fixtureId('customer'), 16);

        $this->postForm('customersignin/passkey/registerOptions');

        $answer = $this->json();
        self::assertFalse($answer['ok'] ?? null);
        self::assertArrayNotHasKey('options', $answer);
        self::assertIsString($answer['redirectUrl'] ?? null);
        self::assertStringContainsString('customer/account/login', $answer['redirectUrl']);
        self::assertNull($this->signedInCustomerId());
    }
}
