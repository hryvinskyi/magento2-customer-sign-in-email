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
use Laminas\Stdlib\ParametersInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Request;

/**
 * Signing in with a code sent by email, through the storefront's pages:
 * - the sign-in page offers the button among the sign-in form's other ways to sign in; the button belongs to a form of
 *   its own outside the sign-in form, so the sign-in form keeps its own button as the one Enter presses; the button
 *   emails a 6-digit code and a link to the account's address and shows the code page, which the full-page cache never
 *   stores; the code signs the customer in and leads to My Account;
 * - a request without an address leads to the page that asks for one;
 * - an address without an account gets the same message and the same code page, no email, and its code page answers
 *   entries as for an account;
 * - five wrong codes, or the right code after ten minutes, leave the code dead and the visitor told to request a new
 *   one; a fourth request for one address within fifteen minutes sends nothing and asks to wait;
 * - the twenty requests a network may make within an hour are counted by the visitor's address the store's proxy
 *   header names, so a visitor who writes a new X-Forwarded-For each time is still refused the twenty-first;
 * - once the wrong codes an address may have within an hour, a website setting, are spent, even the right code is
 *   refused and no new code is sent to the address;
 * - an account with a second step goes on to the second-step page instead of being signed in;
 * - a switched-off method shows no button and refuses requests.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class EmailCodeSignInTest extends StorefrontTestCase
{
    private const SENT = 'If an account exists for %s, we sent a sign-in code to it.';
    private const NO_LONGER_WORKS = 'This code no longer works. Request a new code.';
    private const TOO_MANY_WRONG_CODES = 'Too many wrong codes. Wait an hour and request a new code.';
    private const TOO_MANY_REQUESTS = 'Too many sign-in codes were requested. Wait a few minutes and try again.';
    private const TRUSTED_HEADER = 'web/client_address/trusted_header';
    private const VISITOR_HEADER = 'X-Visitor-Address';

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        Container::get(RemoteAddress::class)->_resetState();
        parent::tearDown();
    }

    public function testTheSignInPageOffersAnEmailCodeAmongTheOtherWaysToSignInThroughAFormOfItsOwn(): void
    {
        $this->get('customer/account/login');

        $body = $this->body();
        $signInForm = $this->firstMatch(
            '#<form[^>]+id="login-form".*?</form>#s',
            $body,
            'The page has the sign-in form'
        )[0];
        $button = $this->firstMatch(
            '#id="customer-signin-alternatives"(?:(?!</form>).)*'
            . '<button[^>]*\\bform="([^"]+)"[^>]*>\\s*<span>Email me a sign-in code</span>#s',
            $signInForm,
            'The sign-in form\'s other ways to sign in hold a button that belongs to another form'
        );
        self::assertDoesNotMatchRegularExpression(
            '#<button[^>]*\\shidden[\\s>=]#',
            $signInForm,
            'The sign-in form holds no hidden button'
        );
        $own = $this->firstMatch(
            sprintf('#<form[^>]*\\bid="%s"[^>]*>.*?</form>#s', preg_quote($button[1], '#')),
            str_replace($signInForm, '', $body),
            'The button\'s form is outside the sign-in form'
        )[0];
        self::assertMatchesRegularExpression('#\\baction="[^"]*customersignin/email/request#', $own);
        self::assertMatchesRegularExpression('#\\bmethod="post"#', $own);
        self::assertMatchesRegularExpression('#name="form_key"[^>]*value="[^"]+"#', $own);
        self::assertMatchesRegularExpression('#<input[^>]*name="login\\[username\\]"#', $own);
        self::assertSame(
            ['#' . $button[1] => ['addressSelector' => '#email']],
            $this->widgetStarts('Hryvinskyi_CustomerSignInEmail/js/email-code-request')
        );
    }

    public function testARequestWithoutAnAddressLeadsToThePageThatAsksForIt(): void
    {
        $this->requestCode('');

        self::assertStringContainsString('customersignin/email/start', $this->location());
        self::assertSame(['Enter your email address.'], $this->messages('error'));
    }

    #[DataFixture(CustomerFixture::class, as: 'ann')]
    public function testTheButtonEmailsACodeWithALinkAndShowsTheCodePage(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->requestCode($email);

        self::assertCount(1, $this->mails->bodiesTo($email));
        self::assertMatchesRegularExpression('/^\d{6}$/', $this->sentCode($email));
        self::assertNotSame('', $this->sentLinkToken($email));
        self::assertStringContainsString('customersignin/email/code', $this->location());
        self::assertSame([sprintf(self::SENT, $email)], $this->messages('success'));

        $this->nextRequest();
        $this->get('customersignin/email/code');

        $this->assertNotStoredByThePageCache();
        self::assertStringContainsString('Enter your code', $this->body());
        self::assertStringContainsString('autocomplete="one-time-code"', $this->body());
    }

    #[DataFixture(CustomerFixture::class, as: 'ann')]
    public function testTheEmailedCodeSignsTheCustomerInAndLeadsToMyAccount(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->requestCode($email);
        $code = $this->sentCode($email);
        $this->nextRequest();

        $this->post('customersignin/email/verify', ['code' => $code]);

        self::assertSame(Container::fixtureId('ann'), $this->signedInCustomerId());
        self::assertStringContainsString('customer/account', $this->location());
    }

    #[DataFixture(CustomerFixture::class, as: 'ann')]
    public function testAnAddressWithoutAnAccountIsAnsweredAsAnAccountIsAndGetsNoEmail(): void
    {
        $this->requestCode(Container::fixtureEmail('ann'));
        $accountAnswer = $this->location();
        $this->nextRequestInAnotherBrowser();

        $this->requestCode('nobody@example.com');

        self::assertSame($accountAnswer, $this->location());
        self::assertSame([sprintf(self::SENT, 'nobody@example.com')], $this->messages('success'));
        self::assertSame([], $this->mails->bodiesTo('nobody@example.com'));

        $this->nextRequest();
        $this->get('customersignin/email/code');

        self::assertStringContainsString('Enter your code', $this->body());

        $this->nextRequest();
        $this->post('customersignin/email/verify', ['code' => '000000']);

        self::assertSame(['That code is not right. You have 4 attempts left.'], $this->messages('error'));
        self::assertStringContainsString('customersignin/email/code', $this->location());
    }

    #[DataFixture(CustomerFixture::class, as: 'ann')]
    public function testFiveWrongCodesLeaveTheCodeDeadAndAskForANewOne(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->requestCode($email);
        $code = $this->sentCode($email);
        $wrong = $code === '000000' ? '111111' : '000000';

        $answers = [];
        for ($entry = 1; $entry <= 5; $entry++) {
            $this->nextRequest();
            $this->post('customersignin/email/verify', ['code' => $wrong]);
            $answers[] = [$this->messages('error'), str_contains($this->location(), 'customersignin/email/code')];
        }

        self::assertSame([
            [['That code is not right. You have 4 attempts left.'], true],
            [['That code is not right. You have 3 attempts left.'], true],
            [['That code is not right. You have 2 attempts left.'], true],
            [['That code is not right. You have 1 attempts left.'], true],
            [['That code is not right, and no attempts are left. Request a new code.'], false],
        ], $answers);

        $this->nextRequest();
        $this->post('customersignin/email/verify', ['code' => $code]);

        self::assertNull($this->signedInCustomerId());
        self::assertSame([self::NO_LONGER_WORKS], $this->messages('error'));
        self::assertStringContainsString('customer/account/login', $this->location());
    }

    #[DataFixture(CustomerFixture::class, as: 'ann')]
    public function testTheRightCodeTenMinutesLaterNoLongerWorks(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->time->at('2026-12-02 10:00:00');
        $this->requestCode($email);
        $code = $this->sentCode($email);
        $this->nextRequest();
        $this->time->at('2026-12-02 10:10:00');

        $this->post('customersignin/email/verify', ['code' => $code]);

        self::assertNull($this->signedInCustomerId());
        self::assertSame([self::NO_LONGER_WORKS], $this->messages('error'));
        self::assertStringContainsString('customer/account/login', $this->location());
    }

    #[DataFixture(CustomerFixture::class, as: 'ann')]
    public function testAFourthRequestForOneAddressWithinFifteenMinutesSendsNothing(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->time->at('2026-12-02 10:00:00');
        for ($request = 1; $request <= 3; $request++) {
            $this->nextRequest();
            $this->requestCode($email);
        }

        $this->nextRequest();
        $this->time->at('2026-12-02 10:14:59');
        $this->requestCode($email);

        self::assertCount(3, $this->mails->bodiesTo($email));
        self::assertSame([self::TOO_MANY_REQUESTS], $this->messages('error'));
        self::assertStringContainsString('customer/account/login', $this->location());
    }

    #[Config(self::TRUSTED_HEADER, self::VISITOR_HEADER)]
    public function testOneVisitorSendingANewForwardedForEachTimeStillMeetsTheLimitOfItsNetwork(): void
    {
        for ($request = 1; $request <= 20; $request++) {
            $this->nextRequestFrom('203.0.113.77', '198.51.100.' . $request);
            $this->requestCode(sprintf('visitor%d@example.com', $request));
        }
        self::assertSame([], $this->messages('error'));

        $this->nextRequestFrom('203.0.113.77', '198.51.100.21');
        $this->requestCode('visitor21@example.com');

        self::assertSame([self::TOO_MANY_REQUESTS], $this->messages('error'));
    }

    #[
        Config('customer_sign_in/email/failures_per_hour', 3, ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'ann')
    ]
    public function testOnceTheWrongCodesOfAnHourAreSpentNoCodeWorksAndNoNewCodeIsSent(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->requestCode($email);
        $code = $this->sentCode($email);
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($entry = 1; $entry <= 3; $entry++) {
            $this->nextRequest();
            $this->post('customersignin/email/verify', ['code' => $wrong]);
        }

        $this->nextRequest();
        $this->post('customersignin/email/verify', ['code' => $code]);

        self::assertNull($this->signedInCustomerId());
        self::assertSame([self::TOO_MANY_WRONG_CODES], $this->messages('error'));
        self::assertStringContainsString('customer/account/login', $this->location());

        $this->nextRequest();
        $this->requestCode($email);

        self::assertCount(1, $this->mails->bodiesTo($email));
        self::assertSame([self::TOO_MANY_WRONG_CODES], $this->messages('error'));
    }

    #[DataFixture(CustomerFixture::class, as: 'ann')]
    public function testAnAccountWithASecondStepGoesOnToTheSecondStepPage(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->enrolSecondStep(Container::fixtureId('ann'));
        $this->requestCode($email);
        $code = $this->sentCode($email);
        $this->nextRequest();

        $this->post('customersignin/email/verify', ['code' => $code]);

        self::assertStringContainsString('customersignin/verify', $this->location());
        self::assertNull($this->signedInCustomerId());
    }

    #[
        Config('customer_sign_in/email/enabled', 0, ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'ann')
    ]
    public function testASwitchedOffMethodShowsNoButtonAndRefusesRequests(): void
    {
        $email = Container::fixtureEmail('ann');
        $this->get('customer/account/login');

        self::assertStringContainsString('login-form', $this->body());
        self::assertStringNotContainsString('customersignin/email/', $this->body());

        $this->nextRequest();
        $this->requestCode($email);

        self::assertSame([], $this->mails->bodiesTo($email));
        self::assertSame(['Email sign-in is not available.'], $this->messages('error'));
        self::assertStringContainsString('customer/account/login', $this->location());
    }

    /**
     * Start the browser's next request, sent through the store's proxy for a visitor
     *
     * The proxy sets the header the store names to the visitor's address; the X-Forwarded-For header is whatever the
     * visitor wrote. Magento resolves the address of each request anew, as a new process would.
     *
     * @param string $visitor
     * @param string $forwardedFor
     * @return void
     */
    private function nextRequestFrom(string $visitor, string $forwardedFor): void
    {
        $this->nextRequest();
        $request = Container::get(RequestInterface::class);
        if (!$request instanceof Request) {
            throw new \LogicException('The test application has no test request.');
        }
        $server = $request->getServer();
        if (!$server instanceof ParametersInterface) {
            throw new \LogicException('The test request has no server parameters.');
        }
        $server->set('HTTP_X_VISITOR_ADDRESS', $visitor);
        $server->set('HTTP_X_FORWARDED_FOR', $forwardedFor);
        Container::get(RemoteAddress::class)->_resetState();
    }

    /**
     * What `x-magento-init` on the page starts a widget with, by the element it starts it on
     *
     * @param string $component
     * @return array<mixed>
     */
    private function widgetStarts(string $component): array
    {
        preg_match_all('#<script type="text/x-magento-init">(.*?)</script>#s', $this->body(), $scripts);
        $starts = [];
        foreach ($scripts[1] as $script) {
            $init = json_decode($script, true);
            foreach (is_array($init) ? $init : [] as $selector => $components) {
                if (is_array($components) && array_key_exists($component, $components)) {
                    $starts[$selector] = $components[$component];
                }
            }
        }

        return $starts;
    }

    /**
     * The first match of a pattern and its groups; the test fails, saying what was looked for, when there is none
     *
     * @param string $pattern
     * @param string $subject
     * @param string $lookedFor
     * @return array<string>
     */
    private function firstMatch(string $pattern, string $subject, string $lookedFor): array
    {
        if (preg_match($pattern, $subject, $match) !== 1) {
            self::fail($lookedFor);
        }

        return $match;
    }
}
