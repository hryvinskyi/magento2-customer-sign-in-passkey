<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInPasskey\Model\Data\StoredPasskey;
use Hryvinskyi\WebAuthn\Api\Data\RegisteredCredentialInterface;

/**
 * The passkeys of every customer, one per factor, each bound to the website it was added on
 *
 * A credential id belongs to one passkey of a website. A passkey goes when its factor is removed.
 */
interface PasskeyStoreInterface
{
    /**
     * Find the passkey of a website that has a credential id
     *
     * @param string $credentialId Raw bytes
     * @param int $websiteId
     * @return StoredPasskey|null
     */
    public function find(string $credentialId, int $websiteId): ?StoredPasskey;

    /**
     * Get the credential ids of a customer's passkeys on a website
     *
     * @param int $customerId
     * @param int $websiteId
     * @return list<string> Raw bytes
     */
    public function credentialIds(int $customerId, int $websiteId): array;

    /**
     * Keep a verified new passkey as the data of a factor
     *
     * A second passkey of a credential id the website already has is refused by the store, never kept beside the
     * first; whoever adds one checks with find() first to tell the customer.
     *
     * @param int $factorId
     * @param int $websiteId
     * @param RegisteredCredentialInterface $credential
     * @return void
     */
    public function add(int $factorId, int $websiteId, RegisteredCredentialInterface $credential): void;

    /**
     * Move a passkey's signature counter, only from the value a check started from
     *
     * @param int $factorId
     * @param int $from The counter the check read
     * @param int $to The counter the device reported now
     * @return bool False when another use moved the counter since it was read
     */
    public function advanceSignCount(int $factorId, int $from, int $to): bool;

    /**
     * Get the authenticator model (AAGUID) a passkey was added with
     *
     * @param int $factorId
     * @return string|null 32 lower-case hex characters, all zeros when the browser hid it; null when the factor has
     *                     no passkey
     */
    public function aaguidOf(int $factorId): ?string;
}
