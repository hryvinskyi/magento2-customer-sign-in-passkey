<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\WebAuthn\Api\Data\RelyingPartyInterface;
use Hryvinskyi\WebAuthn\Api\RelyingPartyResolverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The storefront of the current store view
 */
class CurrentStorefront implements CurrentStorefrontInterface
{
    /**
     * @param StoreManagerInterface $storeManager
     * @param RelyingPartyResolverInterface $relyingParties
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly RelyingPartyResolverInterface $relyingParties
    ) {
    }

    /**
     * @inheritDoc
     */
    public function websiteId(): int
    {
        return (int)$this->storeManager->getStore()->getWebsiteId();
    }

    /**
     * @inheritDoc
     */
    public function relyingParty(): RelyingPartyInterface
    {
        return $this->relyingParties->forStore((int)$this->storeManager->getStore()->getId());
    }
}
