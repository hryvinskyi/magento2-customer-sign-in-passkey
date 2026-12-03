<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInPasskey\Test\Integration\Fixture\NoMethodData;
use Hryvinskyi\CustomerSignInPasskey\Test\Integration\Fixture\PasskeyStorefrontTestCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Data\Form\FormKey;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The passkey parts of the storefront's pages, as the pages render them:
 * - the sign-in page prints the passkey button among the sign-in form's other ways to sign in, and starts the sign-in
 *   widget with the sign-in endpoints and no form key in its config, so that a copy the full-page cache stores serves
 *   every visitor; where passkeys are switched off it has no passkey button;
 * - the second-step page starts the verify widget for a waiting customer who has a passkey;
 * - the Sign-in & Security page lists each passkey by its name as text, with a remove form for the generic remove,
 *   and starts the add widget with the register endpoints.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class PasskeyPagesTest extends PasskeyStorefrontTestCase
{
    private const SIGN_IN_WIDGET = 'Hryvinskyi_CustomerSignInPasskey/js/passkey-sign-in';
    private const VERIFY_WIDGET = 'Hryvinskyi_CustomerSignInPasskey/js/passkey-verify';
    private const REGISTER_WIDGET = 'Hryvinskyi_CustomerSignInPasskey/js/passkey-register';

    public function testTheSignInPageStartsThePasskeyWidgetAmongTheOtherWaysToSignInWithItsEndpointsAndNoFormKey(): void
    {
        $this->get('customer/account/login');

        self::assertMatchesRegularExpression(
            '#<form[^>]+id="login-form"(?:(?!</form>).)*id="customer-signin-alternatives"'
            . '(?:(?!</form>).)*id="customer-signin-passkey"#s',
            $this->body(),
            'The passkey button is one of the sign-in form\'s other ways to sign in'
        );

        $config = $this->widgetConfig(self::SIGN_IN_WIDGET);
        self::assertMatchesRegularExpression(
            '#/customersignin/passkey/signInOptions/?$#',
            $this->text($config, 'optionsUrl')
        );
        self::assertMatchesRegularExpression('#/customersignin/passkey/signIn/?$#', $this->text($config, 'stepUrl'));
        self::assertSame('#email', $config['usernameSelector'] ?? null);
        self::assertStringNotContainsString(
            $this->object(FormKey::class)->getFormKey(),
            (string)json_encode($config),
            'A page the full-page cache stores carries no visitor\'s form key in its scripts\' config'
        );
    }

    #[Config('customer_sign_in/passkey/enabled', 0, ScopeInterface::SCOPE_WEBSITE, 'base')]
    public function testTheSignInPageHasNoPasskeyButtonWherePasskeysAreSwitchedOff(): void
    {
        $this->get('customer/account/login');

        self::assertStringContainsString('id="login-form"', $this->body());
        self::assertStringNotContainsString(self::SIGN_IN_WIDGET, $this->body());
        self::assertStringNotContainsString('customer-signin-passkey', $this->body());
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheSecondStepPageOffersTheWaitingCustomersPasskeyThroughTheVerifyEndpoints(): void
    {
        $customerId = $this->fixtureId('customer');
        $this->enrolPasskey($customerId, 'Laptop');
        $this->enrolSecondStep($customerId);
        $this->signInWithPassword($this->fixtureEmail('customer'));
        self::assertStringContainsString('customersignin/verify', $this->location());
        $this->nextRequest();

        $this->get('customersignin/verify');

        $config = $this->widgetConfig(self::VERIFY_WIDGET);
        self::assertMatchesRegularExpression(
            '#/customersignin/passkey/verifyOptions/?$#',
            $this->text($config, 'optionsUrl')
        );
        self::assertMatchesRegularExpression('#/customersignin/passkey/verify/?$#', $this->text($config, 'stepUrl'));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheAccountSectionListsEachPasskeyByItsNameAsTextAndAddsThroughTheRegisterEndpoints(): void
    {
        $customerId = $this->fixtureId('customer');
        $factorId = $this->enrolPasskey($customerId, '<b>Work</b> laptop');
        $this->signedInMinutesAgo($customerId, 1);

        $this->get('customersignin/security');

        self::assertStringContainsString('&lt;b&gt;Work&lt;/b&gt; laptop', $this->body());
        self::assertStringNotContainsString('<b>Work</b>', $this->body());
        self::assertMatchesRegularExpression(
            sprintf(
                '#<form[^>]+action="[^"]*/customersignin/security/remove/?"[^>]*>(?:(?!</form>).)*'
                . 'name="factor_id" value="%d"#s',
                $factorId
            ),
            $this->body(),
            'The passkey has a remove form that posts its factor to the generic remove'
        );
        $config = $this->widgetConfig(self::REGISTER_WIDGET);
        self::assertMatchesRegularExpression(
            '#/customersignin/passkey/registerOptions/?$#',
            $this->text($config, 'optionsUrl')
        );
        self::assertMatchesRegularExpression('#/customersignin/passkey/register/?$#', $this->text($config, 'stepUrl'));
    }

    /**
     * Give a customer a passkey factor; its device data is not needed to list it
     *
     * @param int $customerId
     * @param string $label
     * @return int The factor's id
     */
    private function enrolPasskey(int $customerId, string $label): int
    {
        return $this->object(FactorEnrolmentInterface::class)
            ->enrol($customerId, 'passkey', $label, new NoMethodData())
            ->getFactor()
            ->getFactorId();
    }

    /**
     * Open a page of the storefront
     *
     * @param string $uri
     * @return void
     */
    private function get(string $uri): void
    {
        $request = $this->getRequest();
        if ($request instanceof HttpRequest) {
            $request->setMethod(HttpRequest::METHOD_GET);
        }
        $this->dispatch($uri);
    }

    /**
     * The HTML of the page the response carries
     *
     * @return string
     */
    private function body(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string)$response->getBody();
    }

    /**
     * The config the page hands a script started by `x-magento-init`
     *
     * @param string $component
     * @return array<mixed>
     */
    private function widgetConfig(string $component): array
    {
        preg_match_all('#<script type="text/x-magento-init">(.*?)</script>#s', $this->body(), $scripts);
        foreach ($scripts[1] as $script) {
            $init = json_decode($script, true);
            foreach (is_array($init) ? $init : [] as $components) {
                if (is_array($components) && is_array($components[$component] ?? null)) {
                    return $components[$component];
                }
            }
        }
        self::fail(sprintf('The page starts no %s.', $component));
    }

    /**
     * A text member of a widget's config
     *
     * @param array<mixed> $config
     * @param string $key
     * @return string
     */
    private function text(array $config, string $key): string
    {
        $value = $config[$key] ?? null;
        self::assertIsString($value, sprintf('The config has the text "%s"', $key));

        return $value;
    }
}
