<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model\Data;

use Hryvinskyi\WebAuthn\Api\Data\AssertionResponseInterface;

/**
 * A use of a passkey the browser sent, beside the passkey of this store it names; not verified yet
 */
class PresentedPasskey
{
    /**
     * @param AssertionResponseInterface $response
     * @param StoredPasskey $passkey
     */
    public function __construct(
        private readonly AssertionResponseInterface $response,
        private readonly StoredPasskey $passkey
    ) {
    }

    /**
     * What the browser sent
     *
     * @return AssertionResponseInterface
     */
    public function getResponse(): AssertionResponseInterface
    {
        return $this->response;
    }

    /**
     * The passkey of this store the browser's answer names
     *
     * @return StoredPasskey
     */
    public function getPasskey(): StoredPasskey
    {
        return $this->passkey;
    }
}
