<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Integration\Fixture;

use Hryvinskyi\CustomerSignIn\Model\CustomerFactors;
use Hryvinskyi\CustomerSignIn\Model\EnrolmentValidator;
use Hryvinskyi\CustomerSignIn\Model\FactorEnrolment;
use Hryvinskyi\CustomerSignIn\Model\SecondStepFactors;
use Hryvinskyi\CustomerSignIn\Model\SecondStepRequirement;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordSignInGuard;
use Hryvinskyi\CustomerSignIn\Model\Method\RecoveryMethod;
use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Model\Notification\EmailFactorChangeNotifier;
use Hryvinskyi\CustomerSignIn\Model\Notification\FactorChangeListeners;
use Hryvinskyi\CustomerSignIn\Model\RecoveryCodes;
use Hryvinskyi\CustomerSignIn\Model\SignInFlow;
use Hryvinskyi\CustomerSignIn\Model\VerificationGate;
use Hryvinskyi\CustomerSignIn\Plugin\Customer\ParkPasswordSignIn;
use Hryvinskyi\CustomerSignIn\Plugin\Integration\RefuseTokenWithoutSecondStep;
use Hryvinskyi\CustomerSignInEmail\Model\EmailMethod;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignIn;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInEntry;
use Hryvinskyi\CustomerSignInFrontend\ViewModel\Pending;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Framework\Interception\PluginListInterface;

/**
 * Gives the test application's method pool the recovery codes, the email method and an enforcing test method
 *
 * The pool, and every service that holds it, is shared by the whole process: they are dropped when the test pool goes
 * in and again by restore(), so the next test builds them from the application's own wiring. The application's list
 * of plugins keeps every plugin it has run, so its plugins are dropped too: a plugin built before the test pool went
 * in would go on asking the pool it was built with.
 */
class TestMethods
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
        RefuseTokenWithoutSecondStep::class,
        Pending::class,
        EmailSignIn::class,
        EmailSignInEntry::class,
    ];

    /**
     * Put the test pool in
     *
     * @return self
     */
    public static function install(): self
    {
        self::forget();
        $objects = Container::objects();
        $pool = $objects->create(MethodPool::class, [
            'methods' => [
                'recovery' => $objects->get(RecoveryMethod::class),
                EmailMethod::CODE => $objects->get(EmailMethod::class),
                EnforcingTestMethod::CODE => $objects->get(EnforcingTestMethod::class),
            ],
        ]);
        $objects->addSharedInstance($pool, MethodPool::class);

        return new self();
    }

    /**
     * Take the test pool out
     *
     * @return void
     */
    public function restore(): void
    {
        self::forget();
    }

    /**
     * @return void
     */
    private static function forget(): void
    {
        Container::forget(self::HOLDERS);
        $plugins = Container::objects()->get(PluginListInterface::class);
        if ($plugins instanceof PluginList) {
            (new \ReflectionProperty(PluginList::class, '_pluginInstances'))->setValue($plugins, []);
        }
    }
}
