<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

/**
 * The name a new passkey is listed under
 *
 * What the customer typed without its surrounding spaces, at most 64 characters; a passkey given no name is called
 * "Passkey".
 */
class PasskeyLabel
{
    /**
     * The longest name a passkey may have, in characters
     */
    public const MAX_LENGTH = 64;

    /**
     * @param PasskeyNotices $notices
     */
    public function __construct(private readonly PasskeyNotices $notices)
    {
    }

    /**
     * The name to list a new passkey under
     *
     * @param string $typed
     * @return string
     * @throws PasskeyRefusedException When the name is longer than 64 characters
     */
    public function normalise(string $typed): string
    {
        $label = trim($typed);
        if ($label === '') {
            return (string)$this->notices->passkey();
        }
        if (mb_strlen($label) > self::MAX_LENGTH) {
            throw new PasskeyRefusedException($this->notices->nameTooLong(self::MAX_LENGTH));
        }

        return $label;
    }
}
