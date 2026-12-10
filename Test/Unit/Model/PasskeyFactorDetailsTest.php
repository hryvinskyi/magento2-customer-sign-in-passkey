<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\Data\Factor;
use Hryvinskyi\CustomerSignInPasskey\Model\AuthenticatorNames;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyFactorDetails;
use Hryvinskyi\CustomerSignInPasskey\Test\Unit\Fake\PasskeyStoreFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the people told about a passkey learn of its provider: its name when the store lists the authenticator model,
 * that the browser hid it, or the model itself to look up; and nothing about another method's factor
 */
class PasskeyFactorDetailsTest extends TestCase
{
    private const LISTED = 'd548826e79b4db40a3d811116f7e8349';

    /**
     * @return array<string, array{string, string|null, array<string, string>}>
     */
    public static function factors(): array
    {
        return [
            'a passkey of a listed model' => ['passkey', self::LISTED, ['Passkey provider' => 'Bitwarden']],
            'a passkey whose browser hid the model' => [
                'passkey',
                '00000000000000000000000000000000',
                ['Passkey provider' => 'Not reported by the browser'],
            ],
            'a passkey of a model the store does not list' => [
                'passkey',
                '0123456789abcdef0123456789abcdef',
                ['Passkey provider' => 'Unknown (AAGUID 01234567-89ab-cdef-0123-456789abcdef)'],
            ],
            'a passkey factor whose passkey is gone' => ['passkey', null, []],
            'a factor of another method' => ['app', self::LISTED, []],
        ];
    }

    /**
     * @param string $method
     * @param string|null $aaguid What the store holds for the factor
     * @param array<string, string> $details
     */
    #[DataProvider('factors')]
    public function testThePasskeyProviderIsNamedWhenItIsKnown(string $method, ?string $aaguid, array $details): void
    {
        $store = new PasskeyStoreFake();
        if ($aaguid !== null) {
            $store->aaguids[5] = $aaguid;
        }
        $provider = new PasskeyFactorDetails(
            $store,
            new AuthenticatorNames([self::LISTED => 'Bitwarden'])
        );

        self::assertSame(
            $details,
            $provider->detailsOf(new Factor(5, 7, $method, 'My key', new \DateTimeImmutable('2026-12-10 10:00:00')))
        );
    }
}
