<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Model;

use Hryvinskyi\CustomerSignInEmail\Model\AddressBoundSubject;
use Hryvinskyi\CustomerSignInEmail\Model\CodeRequest;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignIn;
use Hryvinskyi\CustomerSignInEmail\Model\RequestThrottle;
use Hryvinskyi\CustomerSignInEmail\Model\SignInAccounts;
use Hryvinskyi\CustomerSignInEmail\Model\WrongCodeBudget;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ChallengeSessionFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ClientAddressKeyFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ClockFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ConfigFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\MailerFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\RateLimiterFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\RuleFactoryFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\VerificationCodesFake;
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
 * Requesting a sign-in code by email:
 * - an account that can sign in gets one code with a one-click link, and the session waits for that code; the code is
 *   issued for the account and a keyed hash of its lower-cased address, never for the address itself;
 * - an address without such an account is answered the same way, gets nothing, and the session waits for a decoy;
 * - three requests per address within 15 minutes and twenty per client network within an hour, counted on sliding
 *   windows, after which nothing is sent;
 * - a switched-off method and an empty address count nothing and send nothing.
 */
class EmailSignInTest extends TestCase
{
    private const ANN = 'ann@example.com';
    private const ANN_ID = 42;
    private const UNCONFIRMED = 'new@example.com';
    private const CLIENT = '203.0.113.5';

    /**
     * @var ClockFake
     */
    private ClockFake $clock;

    /**
     * @var ConfigFake
     */
    private ConfigFake $config;

    /**
     * @var RateLimiterFake
     */
    private RateLimiterFake $limiter;

    /**
     * @var VerificationCodesFake
     */
    private VerificationCodesFake $codes;

    /**
     * @var MailerFake
     */
    private MailerFake $mailer;

    /**
     * @var ChallengeSessionFake
     */
    private ChallengeSessionFake $session;

    /**
     * @var EmailSignIn
     */
    private EmailSignIn $signIn;

    protected function setUp(): void
    {
        $this->clock = new ClockFake(new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')));
        $this->config = new ConfigFake(true, 7);
        $this->limiter = new RateLimiterFake($this->clock);
        $this->codes = new VerificationCodesFake();
        $this->mailer = new MailerFake();
        $this->session = new ChallengeSessionFake();
        $this->signIn = new EmailSignIn(
            $this->config,
            $this->stores(),
            new RequestThrottle($this->limiter, new RuleFactoryFake(), new ClientAddressKeyFake()),
            new SignInAccounts($this->customers(), $this->accounts()),
            $this->codes,
            $this->mailer,
            $this->session,
            $this->clock,
            new WrongCodeBudget($this->limiter, new RuleFactoryFake(), $this->config, $this->stores()),
            new AddressBoundSubject($this->customers(), $this->encryptor())
        );
    }

    public function testAnAccountGetsOneCodeWithALinkByEmailAndTheSessionWaitsForIt(): void
    {
        $answer = $this->signIn->requestCode(' Ann@Example.COM ', self::CLIENT);

        self::assertSame(CodeRequest::Accepted, $answer);
        self::assertSame([[
            'purpose' => EmailSignIn::PURPOSE,
            'subject' => self::ANN_ID . ':' . hash_hmac('sha256', self::ANN, 'deployment-key'),
            'digits' => 6,
            'lifetime' => 7 * 60,
            'maxAttempts' => 5,
            'link' => true,
        ]], $this->codes->issued);
        self::assertSame([[
            'email' => self::ANN,
            'code' => $this->codes->returned[0]->getCode(),
            'token' => $this->codes->returned[0]->getLinkToken(),
            'lifetime' => 7,
            'store' => 3,
        ]], $this->mailer->sent);
        self::assertSame($this->codes->returned[0]->getChallengeId(), $this->session->challengeId());
        self::assertNull($this->session->decoyEntriesLeft());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function addressesThatCannotSignIn(): array
    {
        return [
            'no account' => ['nobody@example.com'],
            'an account that still needs its email confirmed' => [self::UNCONFIRMED],
        ];
    }

    #[DataProvider('addressesThatCannotSignIn')]
    public function testAnAddressThatCannotSignInIsAnsweredAlikeAndGetsNothing(string $address): void
    {
        $answer = $this->signIn->requestCode($address, self::CLIENT);

        self::assertSame(CodeRequest::Accepted, $answer);
        self::assertSame([], $this->codes->issued);
        self::assertSame([], $this->mailer->sent);
        self::assertNull($this->session->challengeId());
        self::assertSame(5, $this->session->decoyEntriesLeft());
        self::assertEquals($this->clock->now()->modify('+7 minutes'), $this->session->decoyExpiresAt());
    }

    /**
     * @return array<string, array{int, CodeRequest, int}>
     */
    public static function fourthRequestsForOneAddress(): array
    {
        return [
            'within 15 minutes of the first three' => [899, CodeRequest::Throttled, 3],
            'once the first three are 15 minutes old' => [900, CodeRequest::Accepted, 4],
        ];
    }

    #[DataProvider('fourthRequestsForOneAddress')]
    public function testThreeCodesPerAddressAreSentWithinFifteenMinutes(
        int $secondsLater,
        CodeRequest $expected,
        int $mailsSent
    ): void {
        for ($i = 0; $i < 3; $i++) {
            self::assertSame(CodeRequest::Accepted, $this->signIn->requestCode(self::ANN, '198.51.100.' . $i));
        }
        $this->clock->advance($secondsLater);

        self::assertSame($expected, $this->signIn->requestCode(self::ANN, '192.0.2.1'));
        self::assertCount($mailsSent, $this->mailer->sent);
        self::assertCount($mailsSent, $this->codes->issued);
    }

    public function testAnAddressIsCountedHoweverItIsTyped(): void
    {
        $this->signIn->requestCode(self::ANN, '198.51.100.1');
        $this->signIn->requestCode('ANN@example.com', '198.51.100.2');
        $this->signIn->requestCode(' ann@EXAMPLE.com', '198.51.100.3');

        self::assertSame(CodeRequest::Throttled, $this->signIn->requestCode('Ann@Example.Com ', '192.0.2.1'));
    }

    /**
     * @return array<string, array{int, CodeRequest}>
     */
    public static function twentyFirstRequestsFromOneClient(): array
    {
        return [
            'within an hour of the first twenty' => [3599, CodeRequest::Throttled],
            'once the first twenty are an hour old' => [3600, CodeRequest::Accepted],
        ];
    }

    #[DataProvider('twentyFirstRequestsFromOneClient')]
    public function testTwentyCodesPerClientNetworkAreRequestedWithinAnHour(
        int $secondsLater,
        CodeRequest $expected
    ): void {
        for ($i = 0; $i < 20; $i++) {
            $client = '203.0.113.' . ($i % 2 === 0 ? '5' : '6');
            self::assertSame(
                CodeRequest::Accepted,
                $this->signIn->requestCode('visitor' . $i . '@example.com', $client)
            );
        }
        $this->clock->advance($secondsLater);

        self::assertSame($expected, $this->signIn->requestCode(self::ANN, '203.0.113.7'));
    }

    public function testAThrottledRequestForAnAccountSendsNothing(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->signIn->requestCode('visitor' . $i . '@example.com', self::CLIENT);
        }

        self::assertSame(CodeRequest::Throttled, $this->signIn->requestCode(self::ANN, self::CLIENT));
        self::assertSame([], $this->mailer->sent);
        self::assertSame([], $this->codes->issued);
    }

    public function testASwitchedOffMethodCountsNothingAndSendsNothing(): void
    {
        $this->config->enabled = false;

        self::assertSame(CodeRequest::Unavailable, $this->signIn->requestCode(self::ANN, self::CLIENT));
        self::assertSame(0, $this->limiter->calls);
        self::assertSame([], $this->mailer->sent);
        self::assertNull($this->session->challengeId());
    }

    public function testAnEmptyAddressCountsNothingAndSendsNothing(): void
    {
        self::assertSame(CodeRequest::NoAddress, $this->signIn->requestCode('   ', self::CLIENT));
        self::assertSame(0, $this->limiter->calls);
        self::assertNull($this->session->decoyEntriesLeft());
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
     * Ann, a customer awaiting confirmation, and nobody else, on website 1
     *
     * @return CustomerRepositoryInterface
     */
    private function customers(): CustomerRepositoryInterface
    {
        $known = [
            self::ANN => self::createConfiguredStub(
                CustomerInterface::class,
                ['getId' => self::ANN_ID, 'getEmail' => self::ANN]
            ),
            self::UNCONFIRMED => self::createConfiguredStub(
                CustomerInterface::class,
                ['getId' => 43, 'getEmail' => self::UNCONFIRMED]
            ),
        ];
        $customers = self::createStub(CustomerRepositoryInterface::class);
        $customers->method('get')->willReturnCallback(
            static function (string $email, ?int $websiteId = null) use ($known): CustomerInterface {
                if ($websiteId !== 1 || !isset($known[$email])) {
                    throw new NoSuchEntityException();
                }

                return $known[$email];
            }
        );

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
     * The confirmation state of each known customer
     *
     * @return AccountManagementInterface
     */
    private function accounts(): AccountManagementInterface
    {
        $accounts = self::createStub(AccountManagementInterface::class);
        $accounts->method('getConfirmationStatus')->willReturnCallback(
            static fn (int $customerId): string => $customerId === 43
                ? AccountManagementInterface::ACCOUNT_CONFIRMATION_REQUIRED
                : AccountManagementInterface::ACCOUNT_CONFIRMATION_NOT_REQUIRED
        );

        return $accounts;
    }
}
