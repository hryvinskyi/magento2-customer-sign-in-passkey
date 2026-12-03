<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\ViewModel;

use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyAvailability;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The sign-in page's "Sign in with a passkey" button, and the passkey autofill of its email field
 *
 * Nothing here depends on the visitor, so the sign-in page that prints it stays in the full-page cache.
 */
class SignInButton implements ArgumentInterface
{
    /**
     * The widget the button's template starts
     */
    private const COMPONENT = 'Hryvinskyi_CustomerSignInPasskey/js/passkey-sign-in';

    /**
     * The email field of the platform's sign-in form, which lists passkeys in its autofill
     */
    private const USERNAME_FIELD = '#email';

    /**
     * @param PasskeyAvailability $availability
     * @param WidgetInit $widgets
     */
    public function __construct(
        private readonly PasskeyAvailability $availability,
        private readonly WidgetInit $widgets
    ) {
    }

    /**
     * Whether passkey sign-in is switched on for the current website
     *
     * @return bool
     */
    public function isShown(): bool
    {
        return $this->availability->isOffered();
    }

    /**
     * Get the JSON that starts the sign-in widget on the element the selector finds
     *
     * @param string $selector
     * @return string
     */
    public function getInitJson(string $selector): string
    {
        return $this->widgets->json(
            $selector,
            self::COMPONENT,
            'customersignin/passkey/signInOptions',
            'customersignin/passkey/signIn',
            ['usernameSelector' => self::USERNAME_FIELD]
        );
    }
}
