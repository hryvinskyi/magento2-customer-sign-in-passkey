<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;

/**
 * Keys an address as itself behind a marker, so a test can tell the key from the address
 */
class ClientAddressKeyFake implements ClientAddressKeyInterface
{
    /**
     * @inheritDoc
     */
    public function of(string $address): string
    {
        return 'key-of:' . $address;
    }
}
