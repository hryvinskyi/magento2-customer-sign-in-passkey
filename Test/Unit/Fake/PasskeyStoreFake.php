<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInPasskey\Model\Data\StoredPasskey;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyStoreInterface;
use Hryvinskyi\WebAuthn\Api\Data\RegisteredCredentialInterface;

/**
 * Passkeys in memory; the test decides whether a counter update finds the counter it expects
 */
class PasskeyStoreFake implements PasskeyStoreInterface
{
    /**
     * @var list<StoredPasskey>
     */
    public array $passkeys = [];

    /**
     * @var bool Whether the stored counter still holds the value a counter update starts from
     */
    public bool $counterUnchanged = true;

    /**
     * @var list<array{int, int, int}> Every counter update asked for: factor id, from, to
     */
    public array $counterUpdates = [];

    /**
     * @var array<int, string> The authenticator model of each factor's passkey
     */
    public array $aaguids = [];

    /**
     * @inheritDoc
     */
    public function find(string $credentialId, int $websiteId): ?StoredPasskey
    {
        foreach ($this->passkeys as $passkey) {
            if ($passkey->getCredentialId() === $credentialId) {
                return $passkey;
            }
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function credentialIds(int $customerId, int $websiteId): array
    {
        $ids = [];
        foreach ($this->passkeys as $passkey) {
            if ($passkey->getCustomerId() === $customerId) {
                $ids[] = $passkey->getCredentialId();
            }
        }

        return $ids;
    }

    /**
     * @inheritDoc
     */
    public function add(int $factorId, int $websiteId, RegisteredCredentialInterface $credential): void
    {
        throw new \LogicException('No passkey is added in this test.');
    }

    /**
     * @inheritDoc
     */
    public function advanceSignCount(int $factorId, int $from, int $to): bool
    {
        $this->counterUpdates[] = [$factorId, $from, $to];

        return $this->counterUnchanged;
    }

    /**
     * @inheritDoc
     */
    public function aaguidOf(int $factorId): ?string
    {
        return $this->aaguids[$factorId] ?? null;
    }
}
