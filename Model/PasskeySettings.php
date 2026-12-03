<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the passkey group of the sign-in methods configuration, by website
 */
class PasskeySettings implements PasskeySettingsInterface
{
    private const XML_PATH_ENABLED = 'customer_sign_in/passkey/enabled';
    private const XML_PATH_OPTIONS_PER_CLIENT_HOUR = 'customer_sign_in/passkey/options_per_client_hour';

    /**
     * @param ScopeConfigInterface $config
     */
    public function __construct(private readonly ScopeConfigInterface $config)
    {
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
        $value = $this->config->getValue(
            self::XML_PATH_OPTIONS_PER_CLIENT_HOUR,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );

        return is_numeric($value) ? max(0, (int)$value) : 0;
    }
}
