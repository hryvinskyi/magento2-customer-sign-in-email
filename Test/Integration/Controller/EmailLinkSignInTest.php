<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInEmail\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInEmail\Test\Integration\Fixture\StorefrontTestCase;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * Signing in with the link of the sign-in email, and the page that asks for the address on its own:
 * - opening the link signs nobody in: it moves the link's token into the session and leads to a confirmation page
 *   whose address and form carry no token and which the full-page cache never stores; the page names the account the
 *   link signs into by its masked address, so a visitor sent someone else's link sees whose account it opens; its
 *   button signs the customer in, in any browser;
 * - the link works once: opened again, it leads to the sign-in page and signs nobody in;
 * - the link works only while the account has the address it was sent to: once the address changes, it is answered
 *   as a link that no longer works and signs nobody in;
 * - the page of its own posts the address to the same request as the sign-in page's button, and the full-page
 *   cache never stores it.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class EmailLinkSignInTest extends StorefrontTestCase
{
    #[DataFixture(CustomerFixture::class, as: 'ann')]
    public function testTheEmailedLinkSignsInOnlyFromItsConfirmationButtonAndOnlyOnce(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->requestCode($email);
        $token = $this->sentLinkToken($email);
        $this->nextRequestInAnotherBrowser();

        $this->get('customersignin/email/link', ['token' => $token]);

        self::assertStringContainsString('customersignin/email/confirm', $this->location());
        self::assertStringNotContainsString($token, $this->location());
        self::assertNull($this->signedInCustomerId());

        $this->nextRequest();
        $this->get('customersignin/email/confirm');

        $this->assertNotStoredByThePageCache();
        self::assertStringContainsString('Continue signing in', $this->body());
        self::assertStringContainsString(
            sprintf('You are about to sign in as %s.', $email),
            $this->body()
        );
        self::assertMatchesRegularExpression(
            '#<form[^>]+method="post"[^>]+customersignin/email/linkPost#',
            $this->body()
        );
        self::assertStringNotContainsString($token, $this->body());
        self::assertNull($this->signedInCustomerId());

        $this->nextRequest();
        $this->post('customersignin/email/linkPost');

        self::assertSame(Container::fixtureId('ann'), $this->signedInCustomerId());

        $this->nextRequestInAnotherBrowser();
        $this->get('customersignin/email/link', ['token' => $token]);
        $this->nextRequest();
        $this->get('customersignin/email/confirm');

        self::assertStringContainsString('customer/account/login', $this->location());
        self::assertSame(['This link no longer works. Request a new code.'], $this->messages('error'));

        $this->nextRequest();
        $this->post('customersignin/email/linkPost');

        self::assertNull($this->signedInCustomerId());
    }

    #[DataFixture(CustomerFixture::class, as: 'ann')]
    public function testALinkSentBeforeTheAccountsAddressChangedSignsNobodyIn(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->requestCode($email);
        $token = $this->sentLinkToken($email);
        $customers = Container::get(CustomerRepositoryInterface::class);
        $customers->save($customers->getById(Container::fixtureId('ann'))->setEmail('changed@example.com'));
        $this->nextRequestInAnotherBrowser();

        $this->get('customersignin/email/link', ['token' => $token]);
        $this->nextRequest();
        $this->get('customersignin/email/confirm');

        self::assertStringContainsString('customer/account/login', $this->location());
        self::assertSame(['This link no longer works. Request a new code.'], $this->messages('error'));

        $this->nextRequest();
        $this->post('customersignin/email/linkPost');

        self::assertNull($this->signedInCustomerId());
    }

    public function testThePageOfItsOwnRequestsACodeForTheTypedAddress(): void
    {
        $this->get('customersignin/email/start');

        $this->assertNotStoredByThePageCache();
        self::assertMatchesRegularExpression('#<form[^>]+customersignin/email/request#', $this->body());
        self::assertStringContainsString('name="login[username]"', $this->body());
    }
}
