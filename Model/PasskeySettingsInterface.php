<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

/**
 * The passkey method's settings of a website
 */
interface PasskeySettingsInterface
{
    /**
     * Whether customers may sign in with passkeys and add new ones on the website
     *
     * @param int $websiteId
     * @return bool
     */
    public function isEnabled(int $websiteId): bool;

    /**
     * How many sign-in options one client address may ask for within any hour; 0 for no limit
     *
     * @param int $websiteId
     * @return int
     */
    public function optionsPerClientHour(int $websiteId): int;
}
