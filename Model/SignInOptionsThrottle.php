<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;

/**
 * Counts the sign-in options each client address asks for, within any hour
 *
 * The address is the visitor's as the store resolves it, behind a proxy too when the store names the header that
 * proxy sets.
 *
 * The sign-in page asks for options on every view where the browser can offer passkeys in the address field, and one
 * office or mobile network serves many visitors from one address, so the configured allowance is generous. Addresses
 * are counted by their client key, which groups an IPv6 network of one subscriber. When the counters cannot be used,
 * every request is let through.
 */
class SignInOptionsThrottle
{
    private const BUCKET = 'customer_sign_in_passkey_client';
    private const WINDOW_SECONDS = 3600;

    /**
     * @param RuleRateLimiterInterface $limiter
     * @param RateLimitRuleFactoryInterface $rules
     * @param ClientAddressKeyInterface $clientKeys
     * @param ClientAddressInterface $visitor
     * @param PasskeySettingsInterface $settings
     * @param CurrentStorefrontInterface $storefront
     */
    public function __construct(
        private readonly RuleRateLimiterInterface $limiter,
        private readonly RateLimitRuleFactoryInterface $rules,
        private readonly ClientAddressKeyInterface $clientKeys,
        private readonly ClientAddressInterface $visitor,
        private readonly PasskeySettingsInterface $settings,
        private readonly CurrentStorefrontInterface $storefront
    ) {
    }

    /**
     * Count one request of the client, and say whether it is within the allowance
     *
     * @return bool
     */
    public function allows(): bool
    {
        $rule = $this->rules->create(
            RateLimitRuleInterface::SLIDING_WINDOW,
            self::BUCKET,
            $this->settings->optionsPerClientHour($this->storefront->websiteId()),
            self::WINDOW_SECONDS
        );
        $subject = $this->clientKeys->of($this->visitor->current());

        return $this->limiter->consume($rule, $subject)->getGranted() > 0;
    }
}
