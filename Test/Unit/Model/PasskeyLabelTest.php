<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Model;

use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyLabel;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyNotices;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRefusedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A passkey's name is what the customer typed without surrounding spaces, "Passkey" when they typed nothing, and at
 * most 64 characters
 */
class PasskeyLabelTest extends TestCase
{
    /**
     * @param string $typed
     * @param string $kept
     * @return void
     */
    #[DataProvider('acceptedNames')]
    public function testANameOfUpTo64CharactersIsKept(string $typed, string $kept): void
    {
        self::assertSame($kept, (new PasskeyLabel(new PasskeyNotices()))->normalise($typed));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function acceptedNames(): array
    {
        return [
            'nothing but spaces gets the default name' => ['   ', 'Passkey'],
            '64 characters of two bytes each, between spaces' => [
                ' ' . str_repeat('ü', 64) . ' ',
                str_repeat('ü', 64),
            ],
        ];
    }

    public function testANameOf65CharactersIsRefused(): void
    {
        $this->expectException(PasskeyRefusedException::class);

        (new PasskeyLabel(new PasskeyNotices()))->normalise(str_repeat('a', 65));
    }
}
