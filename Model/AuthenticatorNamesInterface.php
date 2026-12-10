<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

/**
 * The name of the passkey provider behind an authenticator model (AAGUID)
 */
interface AuthenticatorNamesInterface
{
    /**
     * The provider's name, or null when the model is not known
     *
     * @param string $aaguid 32 hex characters, without dashes
     * @return string|null
     */
    public function nameOf(string $aaguid): ?string;
}
