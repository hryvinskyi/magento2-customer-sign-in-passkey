<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\WebAuthn\Api\Data\RelyingPartyInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * The storefront the request runs on: its website, and the relying party its passkeys are bound to
 */
interface CurrentStorefrontInterface
{
    /**
     * The id of the website of the request's store view
     *
     * @return int
     */
    public function websiteId(): int;

    /**
     * The relying party of the request's store view
     *
     * @return RelyingPartyInterface
     * @throws LocalizedException When the store view's secure base URL names no host
     */
    public function relyingParty(): RelyingPartyInterface;
}
