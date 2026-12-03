<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInPasskey\Model\CurrentStorefrontInterface;
use Hryvinskyi\WebAuthn\Api\Data\RelyingPartyInterface;
use Hryvinskyi\WebAuthn\Model\Data\RelyingParty;

/**
 * Website 1 of a store at https://shop.example.test
 */
class StorefrontFake implements CurrentStorefrontInterface
{
    public const WEBSITE_ID = 1;

    /**
     * @inheritDoc
     */
    public function websiteId(): int
    {
        return self::WEBSITE_ID;
    }

    /**
     * @inheritDoc
     */
    public function relyingParty(): RelyingPartyInterface
    {
        return new RelyingParty('shop.example.test', 'Example Shop', ['https://shop.example.test']);
    }
}
