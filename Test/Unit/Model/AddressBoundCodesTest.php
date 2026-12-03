<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Model;

use Hryvinskyi\CustomerSignInEmail\Model\AddressBoundSubject;
use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryVerdict;
use Hryvinskyi\CustomerSignInEmail\Model\CodeRequest;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignIn;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInEntry;
use Hryvinskyi\CustomerSignInEmail\Model\RequestThrottle;
use Hryvinskyi\CustomerSignInEmail\Model\SignInAccounts;
use Hryvinskyi\CustomerSignInEmail\Model\WrongCodeBudget;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ChallengeSessionFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ClientAddressKeyFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ClockFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\CodeEntryFactoryFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ConfigFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\MailerFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\RateLimiterFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\RuleFactoryFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\SignInFlowFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\VerificationCodesFake;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A code or a link signs in only while the account still has the address it was sent to:
 * - an account whose address changed since, or that is gone, is answered as for a code or link that no longer works;
 * - a change of letter case only is no change of address.
 */
class AddressBoundCodesTest extends TestCase
{
    private const ANN = 'ann@example.com';
    private const ANN_ID = 42;
    private const CLIENT = '203.0.113.5';

    /**
     * @var string|null The account's address now; null once the account is gone
     */
    private ?string $currentEmail = self::ANN;

    /**
     * @var VerificationCodesFake
     */
    private VerificationCodesFake $codes;

    /**
     * @var SignInFlowFake
     */
    private SignInFlowFake $flow;

    /**
     * @var EmailSignIn
     */
    private EmailSignIn $signIn;

    /**
     * @var EmailSignInEntry
     */
    private EmailSignInEntry $entry;

    protected function setUp(): void
    {
        $clock = new ClockFake(new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')));
        $config = new ConfigFake();
        $limiter = new RateLimiterFake($clock);
        $stores = $this->stores();
        $budget = new WrongCodeBudget($limiter, new RuleFactoryFake(), $config, $stores);
        $customers = $this->customers();
        $subjects = new AddressBoundSubject($customers, $this->encryptor());
        $session = new ChallengeSessionFake();
        $this->codes = new VerificationCodesFake();
        $this->flow = new SignInFlowFake();
        $this->signIn = new EmailSignIn(
            $config,
            $stores,
            new RequestThrottle($limiter, new RuleFactoryFake(), new ClientAddressKeyFake()),
            new SignInAccounts($customers, $this->accounts()),
            $this->codes,
            new MailerFake(),
            $session,
            $clock,
            $budget,
            $subjects
        );
        $this->entry = new EmailSignInEntry(
            $this->codes,
            $session,
            $this->flow,
            new CodeEntryFactoryFake(),
            $clock,
            $budget,
            $subjects
        );
    }

    /**
     * @return array<string, array{string, string|null, CodeEntryVerdict, list<string>}>
     */
    public static function accountsWhenTheCodeIsUsed(): array
    {
        return [
            'a code, the address unchanged' => ['code', self::ANN, CodeEntryVerdict::Completed, ['42:email']],
            'a code, the address changed only in case' => [
                'code',
                'Ann@Example.COM',
                CodeEntryVerdict::Completed,
                ['42:email'],
            ],
            'a code, the address changed' => ['code', 'bob@example.com', CodeEntryVerdict::CodeNoLongerWorks, []],
            'a code, the account gone' => ['code', null, CodeEntryVerdict::CodeNoLongerWorks, []],
            'a link, the address changed' => ['link', 'bob@example.com', CodeEntryVerdict::LinkNoLongerWorks, []],
        ];
    }

    /**
     * @param string $used
     * @param string|null $emailNow
     * @param CodeEntryVerdict $verdict
     * @param list<string> $completed
     */
    #[DataProvider('accountsWhenTheCodeIsUsed')]
    public function testACodeSignsInOnlyWhileTheAccountHasTheAddressItWasSentTo(
        string $used,
        ?string $emailNow,
        CodeEntryVerdict $verdict,
        array $completed
    ): void {
        self::assertSame(CodeRequest::Accepted, $this->signIn->requestCode(self::ANN, self::CLIENT));
        $issued = $this->codes->returned[0];
        $subject = $this->codes->issued[0]['subject'];
        $this->codes->answerCode($issued->getChallengeId(), VerificationStatus::Verified, $subject);
        $token = (string)$issued->getLinkToken();
        $this->codes->answerLink(EmailSignIn::PURPOSE, $token, VerificationStatus::Verified, $subject);
        $this->currentEmail = $emailNow;

        if ($used === 'link') {
            $this->entry->holdLinkToken($token);
            self::assertFalse($this->entry->isLinkLive());
            $entry = $this->entry->followLink();
        } else {
            $entry = $this->entry->enterCode($issued->getCode());
        }

        self::assertSame($verdict, $entry->getVerdict());
        self::assertSame($completed, $this->flow->completed);
    }

    /**
     * Ann, whose address is whatever the test made it, on website 1
     *
     * @return CustomerRepositoryInterface
     */
    private function customers(): CustomerRepositoryInterface
    {
        $customers = self::createStub(CustomerRepositoryInterface::class);
        $customers->method('get')->willReturnCallback(
            function (string $email, ?int $websiteId = null): CustomerInterface {
                if ($websiteId !== 1 || $this->currentEmail === null || $email !== $this->currentEmail) {
                    throw new NoSuchEntityException();
                }

                return $this->ann();
            }
        );
        $customers->method('getById')->willReturnCallback(
            function (int $customerId): CustomerInterface {
                if ($customerId !== self::ANN_ID || $this->currentEmail === null) {
                    throw new NoSuchEntityException();
                }

                return $this->ann();
            }
        );

        return $customers;
    }

    /**
     * Ann as she is now
     *
     * @return CustomerInterface
     */
    private function ann(): CustomerInterface
    {
        return self::createConfiguredStub(
            CustomerInterface::class,
            ['getId' => self::ANN_ID, 'getEmail' => $this->currentEmail]
        );
    }

    /**
     * A keyed hash, as the deployment's key makes one
     *
     * @return EncryptorInterface
     */
    private function encryptor(): EncryptorInterface
    {
        $encryptor = self::createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(
            static fn (string $data): string => hash_hmac('sha256', $data, 'deployment-key')
        );

        return $encryptor;
    }

    /**
     * Every account can sign in
     *
     * @return AccountManagementInterface
     */
    private function accounts(): AccountManagementInterface
    {
        return self::createConfiguredStub(
            AccountManagementInterface::class,
            ['getConfirmationStatus' => AccountManagementInterface::ACCOUNT_CONFIRMATION_NOT_REQUIRED]
        );
    }

    /**
     * A store manager whose current store view is 3, on website 1
     *
     * @return StoreManagerInterface
     */
    private function stores(): StoreManagerInterface
    {
        $store = self::createConfiguredStub(StoreInterface::class, ['getId' => 3, 'getWebsiteId' => 1]);

        return self::createConfiguredStub(StoreManagerInterface::class, ['getStore' => $store]);
    }
}
