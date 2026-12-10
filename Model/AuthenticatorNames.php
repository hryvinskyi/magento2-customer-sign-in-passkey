<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

/**
 * Names the passkey providers a store lists by their authenticator model (AAGUID)
 *
 * The list is configuration, not code: the package lists the providers most customers use, and a store adds its own
 * through the `names` argument in a global di.xml, keyed by the AAGUID without dashes. A model that is not listed has
 * no name; the caller shows the AAGUID itself.
 */
class AuthenticatorNames implements AuthenticatorNamesInterface
{
    /**
     * @param array $names Provider name by AAGUID, 32 hex characters without dashes
     * @phpstan-param array<string, string> $names
     */
    public function __construct(
        private readonly array $names = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function nameOf(string $aaguid): ?string
    {
        $name = $this->names[$aaguid] ?? null;

        return $name === null || trim($name) === '' ? null : $name;
    }
}
