<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;

/**
 * A passkey request this store does not go on with
 *
 * Its message is a sentence of this module's wording and may be shown to the person. It also says whether the
 * waiting sign-in the request belonged to has ended, so the person is sent to sign in again.
 */
class PasskeyRefusedException extends LocalizedException
{
    /**
     * @param Phrase $phrase
     * @param bool $signInEnded
     * @param \Exception|null $cause
     */
    public function __construct(Phrase $phrase, private readonly bool $signInEnded = false, ?\Exception $cause = null)
    {
        parent::__construct($phrase, $cause);
    }

    /**
     * The sentence the person reads, untranslated until it is rendered
     *
     * @return Phrase
     */
    public function getSentence(): Phrase
    {
        return $this->phrase;
    }

    /**
     * Whether the sign-in the request belonged to can no longer go on
     *
     * @return bool
     */
    public function hasEndedSignIn(): bool
    {
        return $this->signInEnded;
    }
}
