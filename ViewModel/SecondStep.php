<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\ViewModel;

use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyMethod;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The "Sign in with a passkey" button of the second-step page
 *
 * The page shows it whenever the waiting customer has a passkey: a method switched off for the website still
 * finishes a sign-in for the customers who have it.
 */
class SecondStep implements ArgumentInterface
{
    /**
     * The widget the button's template starts
     */
    private const COMPONENT = 'Hryvinskyi_CustomerSignInPasskey/js/passkey-verify';

    /**
     * @param WidgetInit $widgets
     */
    public function __construct(private readonly WidgetInit $widgets)
    {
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
     * Get the JSON that starts the verify widget on the element the selector finds
     *
     * @param string $selector
     * @return string
     */
    public function getInitJson(string $selector): string
    {
        return $this->widgets->json(
            $selector,
            self::COMPONENT,
            'customersignin/passkey/verifyOptions',
            'customersignin/passkey/verify'
        );
    }
}
