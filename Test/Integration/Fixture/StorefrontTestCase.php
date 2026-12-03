<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Integration\Fixture;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\RateLimit\Model\CacheCounterStore;
use Laminas\Http\Header\HeaderInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * One browser on the storefront across several requests, with the email method in the method pool
 *
 * Each request after the first starts from an empty request and response, as the browser's next request does, while
 * the session goes on. Every test starts with no code requests counted and with the application's own clock.
 *
 * Every page of one test is rendered on the same layout, which keeps each block's HTML once it has rendered it, so a
 * test renders at most one page; its other steps are posts and redirects.
 */
abstract class StorefrontTestCase extends AbstractController
{
    /**
     * @var SentMails
     */
    protected SentMails $mails;

    /**
     * @var Time
     */
    protected Time $time;

    /**
     * @var TestMethods
     */
    private TestMethods $methods;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->time = new Time();
        $this->methods = TestMethods::install();
        $this->mails = SentMails::capture();
        Container::get(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
        Container::get(PasswordCheckRegistry::class)->_resetState();
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        Container::get(SignInFlowInterface::class)->cancelPending();
        $this->session()->logout();
        $this->session()->clearStorage();
        Container::get(PasswordCheckRegistry::class)->_resetState();
        Container::get(ManagerInterface::class)->getMessages(true);
        Container::get(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
        $this->mails->stop();
        $this->methods->restore();
        $this->time->restore();
        parent::tearDown();
    }

    /**
     * Enrol a factor of the enforcing test method for a customer, which gives them a second step
     *
     * @param int $customerId
     * @return void
     */
    protected function enrolSecondStep(int $customerId): void
    {
        Container::get(FactorEnrolmentInterface::class)
            ->enrol($customerId, EnforcingTestMethod::CODE, 'My phone', new NoMethodData());
    }

    /**
     * Press "Email me a sign-in code" for an address, as the sign-in form does
     *
     * @param string $email
     * @return void
     */
    protected function requestCode(string $email): void
    {
        $this->post('customersignin/email/request', ['login' => ['username' => $email, 'password' => '']]);
    }

    /**
     * The 6-digit code of the latest sign-in email sent to an address
     *
     * The code is the first element's text after the sentence that announces it; the mail's inlined styles put other
     * digits in between.
     *
     * @param string $email
     * @return string
     */
    protected function sentCode(string $email): string
    {
        $bodies = $this->mails->bodiesTo($email);
        if (preg_match('#sign-in code is:.*?>(\d{6})</#s', (string)end($bodies), $match) !== 1) {
            throw new \LogicException(sprintf(
                'No sign-in code was sent to %s. Last message: %s',
                $email,
                (string)end($bodies)
            ));
        }

        return $match[1];
    }

    /**
     * The token of the sign-in link of the latest sign-in email sent to an address
     *
     * @param string $email
     * @return string
     */
    protected function sentLinkToken(string $email): string
    {
        $bodies = $this->mails->bodiesTo($email);
        if (preg_match('#customersignin/email/link/?\?token=([A-Za-z0-9_-]+)#', (string)end($bodies), $match) !== 1) {
            throw new \LogicException(sprintf('No sign-in link was sent to %s.', $email));
        }

        return $match[1];
    }

    /**
     * Dispatch a storefront GET
     *
     * @param string $uri
     * @param array<string, string> $query
     * @return void
     */
    protected function get(string $uri, array $query = []): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_GET);
        foreach ($query as $name => $value) {
            $request->setQueryValue($name, $value);
        }
        $this->dispatch($uri);
    }

    /**
     * Dispatch a storefront form POST; without a form_key of its own it carries the session's
     *
     * @param string $uri
     * @param array<string, mixed> $fields
     * @return void
     */
    protected function post(string $uri, array $fields = []): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue($fields);
        $this->dispatch($uri);
    }

    /**
     * Start the browser's next request: an empty request and response, in the same session
     *
     * The framework's reset of a request keeps the path the request first resolved, so the next dispatch would route
     * the previous address; a new request has none.
     *
     * @return void
     */
    protected function nextRequest(): void
    {
        $request = $this->httpRequest();
        $request->_resetState();
        (new \ReflectionProperty(HttpRequest::class, 'originalPathInfo'))->setValue($request, '');
        $request->setContent('');
        $response = $this->httpResponse();
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
        $response->setBody('');
        Container::get(PasswordCheckRegistry::class)->_resetState();
        Container::get(ManagerInterface::class)->getMessages(true);
        unset($_COOKIE['mage-messages']);
    }

    /**
     * Start the next request in another browser: a new, empty session
     *
     * @return void
     */
    protected function nextRequestInAnotherBrowser(): void
    {
        $this->session()->logout();
        $this->session()->clearStorage();
        $this->nextRequest();
    }

    /**
     * The address the response redirects to, or an empty string
     *
     * @return string
     */
    protected function location(): string
    {
        $header = $this->httpResponse()->getHeader('Location');

        return $this->httpResponse()->isRedirect() && $header instanceof HeaderInterface
            ? $header->getFieldValue()
            : '';
    }

    /**
     * The body of the response
     *
     * @return string
     */
    protected function body(): string
    {
        return $this->httpResponse()->getBody();
    }

    /**
     * Texts of the messages of a type the visitor is shown next
     *
     * A storefront redirect moves the session's messages into the messages cookie, so both are read.
     *
     * @param string $type
     * @return list<string>
     */
    protected function messages(string $type): array
    {
        return array_values(array_map(
            static fn (mixed $message): string => is_scalar($message) || $message instanceof \Stringable
                ? (string)$message
                : '',
            array_merge($this->getSessionMessages($type), $this->getCookieMessages($type))
        ));
    }

    /**
     * The id of the customer signed in to the session, or null
     *
     * @return int|null
     */
    protected function signedInCustomerId(): ?int
    {
        $id = $this->session()->getCustomerId();

        return $this->session()->isLoggedIn() && is_numeric($id) ? (int)$id : null;
    }

    /**
     * Assert that the page the response rendered is one the full-page cache never stores
     *
     * @return void
     */
    protected function assertNotStoredByThePageCache(): void
    {
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        self::assertFalse(Container::get(LayoutInterface::class)->isCacheable());
    }

    /**
     * @return Session
     */
    protected function session(): Session
    {
        return Container::get(Session::class);
    }

    /**
     * @return HttpRequest
     */
    private function httpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        if (!$request instanceof HttpRequest) {
            throw new \LogicException('The storefront request is not an HTTP request.');
        }

        return $request;
    }

    /**
     * @return HttpResponse
     */
    private function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('The storefront response is not an HTTP response.');
        }

        return $response;
    }
}
