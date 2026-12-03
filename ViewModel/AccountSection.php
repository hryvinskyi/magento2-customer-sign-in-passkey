<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\ViewModel;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyAvailability;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyLabel;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyMethod;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The Passkeys section of the Sign-in & Security page: the customer's passkeys, and adding one
 *
 * The section is shown only where passkeys are switched on for the website.
 */
class AccountSection implements ArgumentInterface
{
    /**
     * The widget the section's template starts
     */
    private const COMPONENT = 'Hryvinskyi_CustomerSignInPasskey/js/passkey-register';

    /**
     * @param PasskeyAvailability $availability
     * @param TimezoneInterface $timezone
     * @param WidgetInit $widgets
     */
    public function __construct(
        private readonly PasskeyAvailability $availability,
        private readonly TimezoneInterface $timezone,
        private readonly WidgetInit $widgets
    ) {
    }

    /**
     * Whether passkeys are switched on for the current website
     *
     * @return bool
     */
    public function isOffered(): bool
    {
        return $this->availability->isOffered();
    }

    /**
     * Get the code of the passkey method, which passkey factors carry
     *
     * @return string
     */
    public function getMethodCode(): string
    {
        return PasskeyMethod::CODE;
    }

    /**
     * Get the longest name a passkey may have, in characters
     *
     * @return int
     */
    public function getNameMaxLength(): int
    {
        return PasskeyLabel::MAX_LENGTH;
    }

    /**
     * Get the day a passkey was added, in the store's time zone and locale
     *
     * @param FactorInterface $passkey
     * @return string
     */
    public function getAddedOn(FactorInterface $passkey): string
    {
        return $this->day($passkey->getCreatedAt());
    }

    /**
     * Get the day a passkey was last used, in the store's time zone and locale
     *
     * @param FactorInterface $passkey
     * @return string|null Null for a passkey never used
     */
    public function getLastUsedOn(FactorInterface $passkey): ?string
    {
        $lastUsedAt = $passkey->getLastUsedAt();

        return $lastUsedAt === null ? null : $this->day($lastUsedAt);
    }

    /**
     * Get the JSON that starts the add widget on the element the selector finds
     *
     * @param string $selector
     * @return string
     */
    public function getInitJson(string $selector): string
    {
        return $this->widgets->json(
            $selector,
            self::COMPONENT,
            'customersignin/passkey/registerOptions',
            'customersignin/passkey/register'
        );
    }

    /**
     * The day of a time, in the store's time zone and locale
     *
     * @param \DateTimeImmutable $time
     * @return string
     */
    private function day(\DateTimeImmutable $time): string
    {
        return $this->timezone->formatDateTime($time, \IntlDateFormatter::MEDIUM, \IntlDateFormatter::NONE);
    }
}
