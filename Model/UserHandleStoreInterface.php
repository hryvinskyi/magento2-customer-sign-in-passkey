<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

/**
 * The user handle of each customer: the account id every passkey of theirs carries, chosen at random
 *
 * One handle per customer, never replaced once kept, and never the customer's id or e-mail address. A handle goes
 * with its customer.
 */
interface UserHandleStoreInterface
{
    /**
     * Get the customer's handle
     *
     * @param int $customerId
     * @return string|null Raw bytes; null when the customer has none yet
     */
    public function find(int $customerId): ?string;

    /**
     * Keep a handle for a customer who has none; a customer who already has one keeps theirs
     *
     * @param int $customerId
     * @param string $handle Raw bytes
     * @return void
     */
    public function add(int $customerId, string $handle): void;
}
