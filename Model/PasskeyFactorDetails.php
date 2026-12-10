<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDetailsProviderInterface;

/**
 * Names the passkey provider of a passkey factor, from the authenticator model the browser reported when it was added
 *
 * A browser may hide the model and report zeros; then the details say so. A model the store does not list is shown as
 * its AAGUID, which the people reading it can look up.
 */
class PasskeyFactorDetails implements FactorDetailsProviderInterface
{
    private const HIDDEN = '00000000000000000000000000000000';

    /**
     * @param PasskeyStoreInterface $passkeys
     * @param AuthenticatorNamesInterface $names
     */
    public function __construct(
        private readonly PasskeyStoreInterface $passkeys,
        private readonly AuthenticatorNamesInterface $names
    ) {
    }

    /**
     * @inheritDoc
     */
    public function detailsOf(FactorInterface $factor): array
    {
        if ($factor->getMethodCode() !== PasskeyMethod::CODE) {
            return [];
        }
        $aaguid = $this->passkeys->aaguidOf($factor->getFactorId());
        if ($aaguid === null) {
            return [];
        }

        return [(string) __('Passkey provider') => $this->provider($aaguid)];
    }

    /**
     * The provider's name, or why there is none
     *
     * @param string $aaguid
     * @return string
     */
    private function provider(string $aaguid): string
    {
        if ($aaguid === self::HIDDEN) {
            return (string) __('Not reported by the browser');
        }

        return $this->names->nameOf($aaguid) ?? (string) __('Unknown (AAGUID %1)', $this->dashed($aaguid));
    }

    /**
     * An AAGUID in the dashed form people look up
     *
     * @param string $aaguid
     * @return string
     */
    private function dashed(string $aaguid): string
    {
        if (strlen($aaguid) !== 32) {
            return $aaguid;
        }

        return implode('-', [
            substr($aaguid, 0, 8),
            substr($aaguid, 8, 4),
            substr($aaguid, 12, 4),
            substr($aaguid, 16, 4),
            substr($aaguid, 20),
        ]);
    }
}
