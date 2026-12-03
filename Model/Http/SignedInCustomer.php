<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model\Http;

use Magento\Customer\Model\Session;

/**
 * The customer signed in to the storefront session
 */
class SignedInCustomer
{
    /**
     * @param Session $session
     */
    public function __construct(private readonly Session $session)
    {
    }

    /**
     * The signed-in customer's id
     *
     * @return int|null Null when nobody is signed in
     */
    public function id(): ?int
    {
        $id = $this->session->getCustomerId();

        return $this->session->isLoggedIn() && is_numeric($id) ? (int)$id : null;
    }
}
