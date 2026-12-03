<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Magento\Framework\Session\SessionManagerInterface;
use Magento\Framework\Session\Storage;

/**
 * Keeps ceremony challenges in the customer session, as hex with the Unix time they were kept
 *
 * A visitor who is not signed in has a customer session too, so the sign-in page's challenge lives there as well.
 */
class CeremonyChallengeStore implements CeremonyChallengeStoreInterface
{
    /**
     * The customer session key that holds the challenges, by purpose
     */
    private const SESSION_KEY = 'hryvinskyi_customer_sign_in_passkey_challenges';

    /**
     * How long a challenge is given back after it was kept
     */
    private const LIFETIME_SECONDS = 300;

    /**
     * @param SessionManagerInterface $session Started here, which binds its storage
     * @param Storage $storage The customer session's data: the session writes only through magic methods
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly SessionManagerInterface $session,
        private readonly Storage $storage,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function put(CeremonyPurpose $purpose, string $challenge): void
    {
        $slots = $this->slots();
        $slots[$purpose->value] = ['challenge' => bin2hex($challenge), 'at' => $this->clock->now()->getTimestamp()];
        $this->storage->setData(self::SESSION_KEY, $slots);
    }

    /**
     * @inheritDoc
     */
    public function take(CeremonyPurpose $purpose): ?string
    {
        $slots = $this->slots();
        $slot = $slots[$purpose->value] ?? null;
        unset($slots[$purpose->value]);
        $this->storage->setData(self::SESSION_KEY, $slots);
        if ($slot === null || $this->clock->now()->getTimestamp() - $slot['at'] > self::LIFETIME_SECONDS) {
            return null;
        }
        $challenge = hex2bin($slot['challenge']);

        return $challenge === false ? null : $challenge;
    }

    /**
     * The well-formed challenges the session holds, by purpose
     *
     * @return array<string, array{challenge: string, at: int}>
     */
    private function slots(): array
    {
        $this->session->start();
        $stored = $this->storage->getData(self::SESSION_KEY);
        $slots = [];
        foreach (is_array($stored) ? $stored : [] as $purpose => $slot) {
            if (is_string($purpose)
                && is_array($slot)
                && is_string($slot['challenge'] ?? null)
                && ctype_xdigit($slot['challenge'])
                && is_int($slot['at'] ?? null)
            ) {
                $slots[$purpose] = ['challenge' => $slot['challenge'], 'at' => $slot['at']];
            }
        }

        return $slots;
    }
}
