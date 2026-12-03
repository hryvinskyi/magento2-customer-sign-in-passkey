<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Model;

use Hryvinskyi\CustomerSignInPasskey\Model\SignInOptionsThrottle;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\ClientAddressKeyFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\RateLimiterFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\RuleFactoryFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\SettingsFake;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\StorefrontFake;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use PHPUnit\Framework\TestCase;

/**
 * Sign-in options are counted per client address key, at the configured number within any hour
 */
class SignInOptionsThrottleTest extends TestCase
{
    public function testAClientThatUsedItsHourlyAllowanceGetsNoMoreOptions(): void
    {
        $limiter = new RateLimiterFake(0);
        $remoteAddress = $this->createStub(RemoteAddress::class);
        $remoteAddress->method('getRemoteAddress')->willReturn('203.0.113.9');
        $throttle = new SignInOptionsThrottle(
            $limiter,
            new RuleFactoryFake(),
            new ClientAddressKeyFake(),
            $remoteAddress,
            new SettingsFake(true, 120),
            new StorefrontFake()
        );

        self::assertFalse($throttle->allows());
        [[$rule, $subject, $requested]] = $limiter->requests;
        self::assertSame(
            [RateLimitRuleInterface::SLIDING_WINDOW, 'customer_sign_in_passkey_client', 120, 3600],
            [$rule->getPolicy(), $rule->getBucket(), $rule->getLimit(), $rule->getWindowSeconds()]
        );
        self::assertSame(['key-of:203.0.113.9', 1], [$subject, $requested]);
    }
}
