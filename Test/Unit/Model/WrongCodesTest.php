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
 * Wrong codes entered for one address, across every code sent to it, on a budget of ten within any hour:
 * - the tenth wrong entry is answered as wrong; the entry after it is refused, the right code included;
 * - while the budget is spent no new code is sent or awaited for the address, until the hour has passed;
 * - the budget is kept per address as it is counted, lower-cased, so it holds however the address is typed;
 * - an address without an account spends its budget and is refused the same way, so nothing tells it apart.
 */
class WrongCodesTest extends TestCase
{
    private const ANN = 'ann@example.com';
    private const ANN_ID = 42;
    private const NOBODY = 'nobody@example.com';
    private const CLIENT = '203.0.113.5';

    /**
     * @var ClockFake
     */
    private ClockFake $clock;

    /**
     * @var VerificationCodesFake
     */
    private VerificationCodesFake $codes;

    /**
     * @var MailerFake
     */
    private MailerFake $mailer;

    /**
     * @var SignInFlowFake
     */
    private SignInFlowFake $flow;

    /**
     * @var ChallengeSessionFake
     */
    private ChallengeSessionFake $session;

    /**
     * @var EmailSignIn
     */
    private EmailSignIn $signIn;

    /**
     * @var EmailSignInEntry
     */
    private EmailSignInEntry $entry;

    /**
     * @var string The subject Ann's codes are issued for
     */
    private string $annSubject;

    protected function setUp(): void
    {
        $this->clock = new ClockFake(new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')));
        $config = new ConfigFake(true, 10, 10);
        $limiter = new RateLimiterFake($this->clock);
        $stores = $this->stores();
        $budget = new WrongCodeBudget($limiter, new RuleFactoryFake(), $config, $stores);
        $customers = $this->customers();
        $subjects = new AddressBoundSubject($customers, $this->encryptor());
        $this->annSubject = $subjects->of($customers->getById(self::ANN_ID));
        $this->codes = new VerificationCodesFake();
        $this->mailer = new MailerFake();
        $this->flow = new SignInFlowFake();
        $this->session = new ChallengeSessionFake();
        $this->signIn = new EmailSignIn(
            $config,
            $stores,
            new RequestThrottle($limiter, new RuleFactoryFake(), new ClientAddressKeyFake()),
            new SignInAccounts($customers, $this->accounts()),
            $this->codes,
            $this->mailer,
            $this->session,
            $this->clock,
            $budget,
            $subjects
        );
        $this->entry = new EmailSignInEntry(
            $this->codes,
            $this->session,
            $this->flow,
            new CodeEntryFactoryFake(),
            $this->clock,
            $budget,
            $subjects
        );
    }

    /**
     * @return array<string, array{string, CodeEntryVerdict}>
     */
    public static function tenthWrongEntries(): array
    {
        return [
            'an account' => [self::ANN, CodeEntryVerdict::WrongCode],
            'an address without an account' => [self::NOBODY, CodeEntryVerdict::NoAttemptsLeft],
        ];
    }

    #[DataProvider('tenthWrongEntries')]
    public function testTheTenthWrongCodeIsAnsweredAsWrongAndTheNextEntryIsRefusedEvenWhenRight(
        string $address,
        CodeEntryVerdict $tenth
    ): void {
        $verdicts = $this->enterTenWrongCodes($address);
        $this->codes->answerCode('challenge-1', VerificationStatus::Verified, $this->annSubject);

        $eleventh = $this->entry->enterCode('123456');

        self::assertSame([$tenth, CodeEntryVerdict::TooManyWrongCodes], [$verdicts[9], $eleventh->getVerdict()]);
        self::assertSame([], $this->flow->completed);
        self::assertFalse($this->entry->hasChallenge());
    }

    /**
     * @return array<string, array{string, int, CodeRequest, int}>
     */
    public static function requestsAfterTenWrongCodes(): array
    {
        return [
            'an account, within the hour' => [self::ANN, 3599, CodeRequest::TooManyWrongCodes, 1],
            'an account, once the hour has passed' => [self::ANN, 3600, CodeRequest::Accepted, 2],
            'an address without an account, within the hour' => [self::NOBODY, 3599, CodeRequest::TooManyWrongCodes, 0],
        ];
    }

    #[DataProvider('requestsAfterTenWrongCodes')]
    public function testAnAddressOutOfWrongCodesGetsNoNewCodeUntilTheHourHasPassed(
        string $address,
        int $secondsLater,
        CodeRequest $expected,
        int $mailsSent
    ): void {
        $this->enterTenWrongCodes($address);
        $this->clock->advance($secondsLater);

        self::assertSame($expected, $this->signIn->requestCode(strtoupper($address), self::CLIENT));
        self::assertCount($mailsSent, $this->mailer->sent);
    }

    /**
     * Request a code for an address, typed in mixed case, and enter ten wrong codes, requesting a new code whenever
     * the awaited one has no entries left
     *
     * @param string $address
     * @return list<CodeEntryVerdict> The answer to each entry
     */
    private function enterTenWrongCodes(string $address): array
    {
        $typed = ' ' . ucfirst($address) . ' ';
        $this->codes->answerCode('challenge-1', VerificationStatus::Wrong, null, 3);
        self::assertSame(CodeRequest::Accepted, $this->signIn->requestCode($typed, self::CLIENT));
        $verdicts = [];
        for ($i = 0; $i < 10; $i++) {
            if ($verdicts !== [] && end($verdicts) === CodeEntryVerdict::NoAttemptsLeft) {
                self::assertSame(CodeRequest::Accepted, $this->signIn->requestCode($typed, self::CLIENT));
            }
            $verdicts[] = $this->entry->enterCode('000000')->getVerdict();
        }

        return $verdicts;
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

    /**
     * Ann, and nobody else, on website 1
     *
     * @return CustomerRepositoryInterface
     */
    private function customers(): CustomerRepositoryInterface
    {
        $ann = self::createConfiguredStub(CustomerInterface::class, ['getId' => self::ANN_ID, 'getEmail' => self::ANN]);
        $customers = self::createStub(CustomerRepositoryInterface::class);
        $customers->method('get')->willReturnCallback(
            static function (string $email, ?int $websiteId = null) use ($ann): CustomerInterface {
                if ($websiteId !== 1 || $email !== self::ANN) {
                    throw new NoSuchEntityException();
                }

                return $ann;
            }
        );
        $customers->method('getById')->willReturn($ann);

        return $customers;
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
     * Every known customer can sign in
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
}
