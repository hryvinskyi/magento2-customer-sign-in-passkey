<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInPasskey\Model\PasskeySettingsInterface;

/**
 * Passkey settings the test sets, the same for every website
 */
class SettingsFake implements PasskeySettingsInterface
{
    /**
     * @param bool $enabled
     * @param int $optionsPerClientHour
     */
    public function __construct(public bool $enabled = true, public int $optionsPerClientHour = 300)
    {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->enabled;
    }

    /**
     * @inheritDoc
     */
    public function optionsPerClientHour(int $websiteId): int
    {
        return $this->optionsPerClientHour;
    }
}
