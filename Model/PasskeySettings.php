<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the passkey group of the sign-in methods configuration, by website
 *
 * The passkey sign-ins of a network per hour are read by the suite's one rule for number settings, at least 0, which
 * is no limit: a value that is not written with digits alone, a missing one included, gives the shipped 300, so a
 * mistyped value never turns the limit off.
 */
class PasskeySettings implements PasskeySettingsInterface
{
    private const XML_PATH_ENABLED = 'customer_sign_in/passkey/enabled';
    private const XML_PATH_OPTIONS_PER_CLIENT_HOUR = 'customer_sign_in/passkey/options_per_client_hour';
    private const DEFAULT_OPTIONS_PER_CLIENT_HOUR = 300;
    private const NO_LIMIT = 0;

    /**
     * @param ScopeConfigInterface $config
     * @param SettingNumberInterface $numbers
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly SettingNumberInterface $numbers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->config->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * @inheritDoc
     */
    public function optionsPerClientHour(int $websiteId): int
    {
        return $this->numbers->wholeNumber(
            $this->config->getValue(self::XML_PATH_OPTIONS_PER_CLIENT_HOUR, ScopeInterface::SCOPE_WEBSITE, $websiteId),
            self::NO_LIMIT
        ) ?? self::DEFAULT_OPTIONS_PER_CLIENT_HOUR;
    }
}
