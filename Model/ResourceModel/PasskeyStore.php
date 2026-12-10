<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model\ResourceModel;

use Hryvinskyi\CustomerSignInPasskey\Model\Data\StoredPasskey;
use Hryvinskyi\CustomerSignInPasskey\Model\Data\StoredPasskeyFactory;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyStoreInterface;
use Hryvinskyi\WebAuthn\Api\Base64UrlInterface;
use Hryvinskyi\WebAuthn\Api\Data\RegisteredCredentialInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Keeps passkeys as rows of the passkey table, each the data of one row of the sign-in factor table
 *
 * A row is found by the SHA-256 of its raw credential id within its website, which a unique key holds to one row; the
 * id itself is kept in base64url to list a customer's passkeys. The foreign key to the factor deletes the row with
 * its factor, so a removed passkey is not found any more.
 */
class PasskeyStore implements PasskeyStoreInterface
{
    public const TABLE = 'hryvinskyi_customer_sign_in_passkey';
    private const FACTOR_TABLE = 'hryvinskyi_customer_sign_in_factor';
    private const MAX_TRANSPORTS_LENGTH = 255;

    /**
     * @param ResourceConnection $resource
     * @param Base64UrlInterface $base64Url
     * @param StoredPasskeyFactory $passkeys
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Base64UrlInterface $base64Url,
        private readonly StoredPasskeyFactory $passkeys
    ) {
    }

    /**
     * @inheritDoc
     */
    public function find(string $credentialId, int $websiteId): ?StoredPasskey
    {
        $connection = $this->resource->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from(['passkey' => $this->resource->getTableName(self::TABLE)], [
                    'factor_id',
                    'public_key',
                    'sign_count',
                ])
                ->join(
                    ['factor' => $this->resource->getTableName(self::FACTOR_TABLE)],
                    'factor.factor_id = passkey.factor_id',
                    ['customer_id']
                )
                ->where('passkey.website_id = ?', $websiteId)
                ->where('passkey.credential_hash = ?', hash('sha256', $credentialId))
        );
        if (!is_array($row)
            || !is_numeric($row['factor_id'] ?? null)
            || !is_numeric($row['customer_id'] ?? null)
            || !is_string($row['public_key'] ?? null)
            || !is_numeric($row['sign_count'] ?? null)
        ) {
            return null;
        }

        return $this->passkeys->create([
            'factorId' => (int)$row['factor_id'],
            'customerId' => (int)$row['customer_id'],
            'credentialId' => $credentialId,
            'publicKeyPem' => $row['public_key'],
            'signCount' => (int)$row['sign_count'],
        ]);
    }

    /**
     * @inheritDoc
     */
    public function credentialIds(int $customerId, int $websiteId): array
    {
        $connection = $this->resource->getConnection();
        $encoded = $connection->fetchCol(
            $connection->select()
                ->from(['passkey' => $this->resource->getTableName(self::TABLE)], ['credential_id'])
                ->join(
                    ['factor' => $this->resource->getTableName(self::FACTOR_TABLE)],
                    'factor.factor_id = passkey.factor_id',
                    []
                )
                ->where('factor.customer_id = ?', $customerId)
                ->where('passkey.website_id = ?', $websiteId)
                ->order('passkey.factor_id ASC')
        );

        $ids = [];
        foreach ($encoded as $id) {
            if (is_string($id)) {
                $ids[] = $this->base64Url->decode($id);
            }
        }

        return $ids;
    }

    /**
     * @inheritDoc
     */
    public function add(int $factorId, int $websiteId, RegisteredCredentialInterface $credential): void
    {
        $this->resource->getConnection()->insert($this->resource->getTableName(self::TABLE), [
            'factor_id' => $factorId,
            'website_id' => $websiteId,
            'credential_id' => $this->base64Url->encode($credential->getCredentialId()),
            'credential_hash' => hash('sha256', $credential->getCredentialId()),
            'public_key' => $credential->getPublicKeyPem(),
            'sign_count' => $credential->getSignCount(),
            'aaguid' => $credential->getAaguid(),
            'transports' => mb_substr(implode(',', $credential->getTransports()), 0, self::MAX_TRANSPORTS_LENGTH),
        ]);
    }

    /**
     * @inheritDoc
     *
     * A device that does not count reports 0 every time; with nothing to move, the counter holds.
     */
    public function advanceSignCount(int $factorId, int $from, int $to): bool
    {
        if ($from === $to) {
            return true;
        }

        return $this->resource->getConnection()->update(
            $this->resource->getTableName(self::TABLE),
            ['sign_count' => $to],
            ['factor_id = ?' => $factorId, 'sign_count = ?' => $from]
        ) === 1;
    }

    /**
     * @inheritDoc
     */
    public function aaguidOf(int $factorId): ?string
    {
        $connection = $this->resource->getConnection();
        // fetchOne() answers false when no row matches.
        $aaguid = (string) $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(self::TABLE), ['aaguid'])
                ->where('factor_id = ?', $factorId)
        );

        return $aaguid === '' ? null : $aaguid;
    }
}
