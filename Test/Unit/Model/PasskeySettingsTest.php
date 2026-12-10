<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\SettingNumber;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeySettings;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The passkey sign-ins of a network per hour are read by the suite's rule for number settings: 0, the least value,
 * is no limit, and a mistyped value gives the shipped 300, so it never turns the limit off
 */
class PasskeySettingsTest extends TestCase
{
    /**
     * @param string $stored
     * @param int $limit
     * @return void
     */
    #[DataProvider('storedLimits')]
    public function testAMistypedLimitGivesTheShippedLimit(string $stored, int $limit): void
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn($stored);

        self::assertSame($limit, (new PasskeySettings($config, new SettingNumber()))->optionsPerClientHour(1));
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function storedLimits(): array
    {
        return [
            'zero, the least value, is no limit' => ['0', 0],
            'a mistyped limit gives 300' => ['300x', 300],
        ];
    }
}
