<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model\ResourceModel;

use Hryvinskyi\CustomerSignInPasskey\Model\UserHandleStoreInterface;
use Hryvinskyi\WebAuthn\Api\Base64UrlInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Keeps user handles in base64url, one row per customer, deleted with the customer by a foreign key
 */
class UserHandleStore implements UserHandleStoreInterface
{
    public const TABLE = 'hryvinskyi_customer_sign_in_passkey_user';

    /**
     * @param ResourceConnection $resource
     * @param Base64UrlInterface $base64Url
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Base64UrlInterface $base64Url
    ) {
    }

    /**
     * @inheritDoc
     */
    public function find(int $customerId): ?string
    {
        $connection = $this->resource->getConnection();
        $handle = (string)$connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(self::TABLE), ['user_handle'])
                ->where('customer_id = ?', $customerId)
        );

        return $handle === '' ? null : $this->base64Url->decode($handle);
    }

    /**
     * @inheritDoc
     *
     * Two requests that both find no handle each add one; the first row wins and the second insert changes nothing.
     */
    public function add(int $customerId, string $handle): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(self::TABLE),
            ['customer_id' => $customerId, 'user_handle' => $this->base64Url->encode($handle)],
            ['customer_id']
        );
    }
}
