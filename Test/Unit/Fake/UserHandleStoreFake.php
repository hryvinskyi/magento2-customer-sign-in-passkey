<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInPasskey\Model\UserHandleStoreInterface;

/**
 * User handles in memory, by customer id
 */
class UserHandleStoreFake implements UserHandleStoreInterface
{
    /**
     * @param array<int, string> $handles
     */
    public function __construct(public array $handles = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function find(int $customerId): ?string
    {
        return $this->handles[$customerId] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function add(int $customerId, string $handle): void
    {
        $this->handles[$customerId] ??= $handle;
    }
}
