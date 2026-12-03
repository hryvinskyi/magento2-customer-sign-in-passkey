<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;

/**
 * Passkeys: a passkey the device verified the person for signs in on its own, and answers a second step that is due
 *
 * Having a passkey makes a second step due after a password or an email code, so the first passkey of an account
 * comes with its recovery codes; signing in with the passkey itself needs no second step.
 */
class PasskeyMethod implements SignInMethodInterface
{
    public const CODE = 'passkey';

    /**
     * @param PasskeySettingsInterface $settings
     * @param PasskeyNotices $notices
     */
    public function __construct(
        private readonly PasskeySettingsInterface $settings,
        private readonly PasskeyNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)$this->notices->passkey();
    }

    /**
     * @inheritDoc
     */
    public function getRoles(): array
    {
        return [SignInRole::SignIn, SignInRole::Verification, SignInRole::Enforcement];
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->settings->isEnabled($websiteId);
    }
}
