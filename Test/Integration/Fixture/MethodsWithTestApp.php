<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\Test\Integration\Fixture;

use Hryvinskyi\CustomerSignIn\Model\CustomerFactors;
use Hryvinskyi\CustomerSignIn\Model\EnrolmentValidator;
use Hryvinskyi\CustomerSignIn\Model\FactorEnrolment;
use Hryvinskyi\CustomerSignIn\Model\SecondStepFactors;
use Hryvinskyi\CustomerSignIn\Model\SecondStepRequirement;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordSignInGuard;
use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Model\Notification\EmailFactorChangeNotifier;
use Hryvinskyi\CustomerSignIn\Model\Notification\FactorChangeListeners;
use Hryvinskyi\CustomerSignIn\Model\RecoveryCodes;
use Hryvinskyi\CustomerSignIn\Model\SignInFlow;
use Hryvinskyi\CustomerSignIn\Model\VerificationGate;
use Hryvinskyi\CustomerSignIn\Plugin\Customer\ParkPasswordSignIn;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyRegistration;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeySignIn;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyVerification;
use Hryvinskyi\CustomerSignInPasskey\Model\VerificationOptions;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Framework\Interception\PluginListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;

/**
 * Gives the test application's method pool the enforcing test method beside every method the installed modules
 * contribute, the passkey among them
 *
 * The pool, and every service that holds it, is shared by the whole process: they are dropped when the test method
 * goes in and again by restore(), so the next test builds them from the application's own wiring. The application's
 * list of plugins keeps every plugin it has run, apart from the shared instances, so its plugins are dropped too: a
 * plugin built before the test method went in would go on asking the pool it was built with.
 */
class MethodsWithTestApp
{
    /**
     * Services that hold the method pool, directly or through another of them
     */
    private const HOLDERS = [
        MethodPool::class,
        CustomerFactors::class,
        SecondStepFactors::class,
        EnrolmentValidator::class,
        FactorEnrolment::class,
        SecondStepRequirement::class,
        RecoveryCodes::class,
        EmailFactorChangeNotifier::class,
        FactorChangeListeners::class,
        SignInFlow::class,
        VerificationGate::class,
        PasswordSignInGuard::class,
        ParkPasswordSignIn::class,
        PasskeySignIn::class,
        PasskeyVerification::class,
        PasskeyRegistration::class,
        VerificationOptions::class,
    ];

    /**
     * Put the test method in, beside the methods the application's wiring contributes
     *
     * @return self
     */
    public static function install(): self
    {
        $objects = self::objects();
        self::forget($objects);
        $wired = $objects->get(MethodPool::class);
        if (!$wired instanceof MethodPool) {
            throw new \LogicException('The test application has no method pool.');
        }
        $pool = $objects->create(MethodPool::class, [
            'methods' => $wired->all() + [EnforcingTestMethod::CODE => $objects->get(EnforcingTestMethod::class)],
        ]);
        self::forget($objects);
        $objects->addSharedInstance($pool, MethodPool::class);

        return new self();
    }

    /**
     * Take the test method out
     *
     * @return void
     */
    public function restore(): void
    {
        self::forget(self::objects());
    }

    /**
     * @param ObjectManager $objects
     * @return void
     */
    private static function forget(ObjectManager $objects): void
    {
        foreach (self::HOLDERS as $holder) {
            $objects->removeSharedInstance($holder);
        }
        $plugins = $objects->get(PluginListInterface::class);
        if ($plugins instanceof PluginList) {
            (new \ReflectionProperty(PluginList::class, '_pluginInstances'))->setValue($plugins, []);
        }
    }

    /**
     * @return ObjectManager
     */
    private static function objects(): ObjectManager
    {
        $objects = Bootstrap::getObjectManager();
        if (!$objects instanceof ObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }

        return $objects;
    }
}
