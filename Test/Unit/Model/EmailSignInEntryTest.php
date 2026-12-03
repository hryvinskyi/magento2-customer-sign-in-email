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
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignIn;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInEntry;
use Hryvinskyi\CustomerSignInEmail\Model\WrongCodeBudget;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ChallengeSessionFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ClockFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\CodeEntryFactoryFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\ConfigFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\RateLimiterFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\RuleFactoryFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\SignInFlowFake;
use Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake\VerificationCodesFake;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Entering the emailed code, and following the emailed link:
 * - the right code, or a live link, finishes the first step of the sign-in for the customer it was sent to, once;
 * - a wrong code tells the entries left, and says when it was the last one; a code that no longer works is forgotten;
 * - a decoy is answered entry by entry and over time exactly as a real code is, and never signs anybody in;
 * - a held link is checked without being used up, and is dropped once followed, whether it worked or not.
 */
class EmailSignInEntryTest extends TestCase
{
    private const CHALLENGE = 'challenge-a';
    private const ADDRESS = 'ann@example.com';
    private const TOKEN = 'link-token-a';

    /**
     * @var ClockFake
     */
    private ClockFake $clock;

    /**
     * @var VerificationCodesFake
     */
    private VerificationCodesFake $codes;

    /**
     * @var ChallengeSessionFake
     */
    private ChallengeSessionFake $session;

    /**
     * @var SignInFlowFake
     */
    private SignInFlowFake $flow;

    /**
     * @var EmailSignInEntry
     */
    private EmailSignInEntry $entry;

    /**
     * @var string The subject a code for customer 42 at the awaited address is issued for
     */
    private string $subject;

    protected function setUp(): void
    {
        $this->clock = new ClockFake(new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')));
        $this->codes = new VerificationCodesFake();
        $this->session = new ChallengeSessionFake();
        $this->flow = new SignInFlowFake();
        $customer = self::createConfiguredStub(CustomerInterface::class, ['getId' => 42, 'getEmail' => self::ADDRESS]);
        $customers = self::createConfiguredStub(CustomerRepositoryInterface::class, ['getById' => $customer]);
        $encryptor = self::createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(
            static fn (string $data): string => hash_hmac('sha256', $data, 'deployment-key')
        );
        $subjects = new AddressBoundSubject($customers, $encryptor);
        $this->subject = $subjects->of($customer);
        $this->entry = new EmailSignInEntry(
            $this->codes,
            $this->session,
            $this->flow,
            new CodeEntryFactoryFake(),
            $this->clock,
            new WrongCodeBudget(
                new RateLimiterFake($this->clock),
                new RuleFactoryFake(),
                new ConfigFake(),
                self::createConfiguredStub(
                    StoreManagerInterface::class,
                    ['getStore' => self::createConfiguredStub(StoreInterface::class, ['getWebsiteId' => 1])]
                )
            ),
            $subjects
        );
    }

    public function testTheRightCodeFinishesTheFirstStepOfItsCustomerByEmail(): void
    {
        $this->session->keepChallenge(self::CHALLENGE, self::ADDRESS);
        $this->codes->answerCode(self::CHALLENGE, VerificationStatus::Verified, $this->subject);

        $entry = $this->entry->enterCode('123456');

        self::assertSame(CodeEntryVerdict::Completed, $entry->getVerdict());
        self::assertSame($this->flow->outcome, $entry->getOutcome());
        self::assertSame(['42:email'], $this->flow->completed);
        self::assertSame([self::CHALLENGE . ':123456'], $this->codes->verified);
        self::assertNull($this->session->challengeId());
    }

    /**
     * @return array<string, array{int, CodeEntryVerdict}>
     */
    public static function wrongCodes(): array
    {
        return [
            'with entries left' => [3, CodeEntryVerdict::WrongCode],
            'on the last entry' => [0, CodeEntryVerdict::NoAttemptsLeft],
        ];
    }

    #[DataProvider('wrongCodes')]
    public function testAWrongCodeTellsTheEntriesLeftAndKeepsTheCode(int $attemptsLeft, CodeEntryVerdict $verdict): void
    {
        $this->session->keepChallenge(self::CHALLENGE, self::ADDRESS);
        $this->codes->answerCode(self::CHALLENGE, VerificationStatus::Wrong, null, $attemptsLeft);

        $entry = $this->entry->enterCode('000000');

        self::assertSame([$verdict, $attemptsLeft], [$entry->getVerdict(), $entry->getAttemptsLeft()]);
        self::assertSame([], $this->flow->completed);
        self::assertSame(self::CHALLENGE, $this->session->challengeId());
    }

    /**
     * @return array<string, array{VerificationStatus}>
     */
    public static function codesThatNoLongerWork(): array
    {
        return [
            'expired' => [VerificationStatus::Expired],
            'out of entries' => [VerificationStatus::Exhausted],
            'used or unknown' => [VerificationStatus::Unknown],
        ];
    }

    #[DataProvider('codesThatNoLongerWork')]
    public function testACodeThatNoLongerWorksIsAnsweredSoAndForgotten(VerificationStatus $status): void
    {
        $this->session->keepChallenge(self::CHALLENGE, self::ADDRESS);
        $this->codes->answerCode(self::CHALLENGE, $status);

        $entry = $this->entry->enterCode('123456');

        self::assertSame(CodeEntryVerdict::CodeNoLongerWorks, $entry->getVerdict());
        self::assertSame([], $this->flow->completed);
        self::assertNull($this->session->challengeId());
    }

    public function testWithoutARequestedCodeNothingIsCompared(): void
    {
        $entry = $this->entry->enterCode('123456');

        self::assertSame(CodeEntryVerdict::CodeNoLongerWorks, $entry->getVerdict());
        self::assertSame([], $this->codes->verified);
    }

    public function testADecoyIsAnsweredAsAWrongCodeUntilItsEntriesRunOut(): void
    {
        $this->session->keepDecoy(EmailSignIn::MAX_ATTEMPTS, $this->clock->now()->modify('+10 minutes'), self::ADDRESS);

        $answers = [];
        for ($i = 0; $i < 6; $i++) {
            $entry = $this->entry->enterCode('123456');
            $answers[] = [$entry->getVerdict(), $entry->getAttemptsLeft()];
        }

        self::assertSame([
            [CodeEntryVerdict::WrongCode, 4],
            [CodeEntryVerdict::WrongCode, 3],
            [CodeEntryVerdict::WrongCode, 2],
            [CodeEntryVerdict::WrongCode, 1],
            [CodeEntryVerdict::NoAttemptsLeft, 0],
            [CodeEntryVerdict::CodeNoLongerWorks, 0],
        ], $answers);
        self::assertSame([], $this->flow->completed);
    }

    /**
     * @return array<string, array{int, CodeEntryVerdict}>
     */
    public static function decoyEntriesOverTime(): array
    {
        return [
            'a second before its expiry' => [599, CodeEntryVerdict::WrongCode],
            'at its expiry' => [600, CodeEntryVerdict::CodeNoLongerWorks],
        ];
    }

    #[DataProvider('decoyEntriesOverTime')]
    public function testADecoyNoLongerWorksFromItsExpiry(int $secondsLater, CodeEntryVerdict $verdict): void
    {
        $this->session->keepDecoy(
            EmailSignIn::MAX_ATTEMPTS,
            $this->clock->now()->modify('+600 seconds'),
            self::ADDRESS
        );
        $this->clock->advance($secondsLater);

        self::assertSame($verdict, $this->entry->enterCode('123456')->getVerdict());
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function sessions(): array
    {
        return [
            'no code requested' => ['none', false],
            'a code sent to an account' => ['challenge', true],
            'a decoy for an address without an account' => ['decoy', true],
        ];
    }

    #[DataProvider('sessions')]
    public function testTheCodePageIsOfferedWhileACodeOrADecoyIsAwaited(string $waitsFor, bool $offered): void
    {
        if ($waitsFor === 'challenge') {
            $this->session->keepChallenge(self::CHALLENGE, self::ADDRESS);
        }
        if ($waitsFor === 'decoy') {
            $this->session->keepDecoy(
                EmailSignIn::MAX_ATTEMPTS,
                $this->clock->now()->modify('+10 minutes'),
                self::ADDRESS
            );
        }

        self::assertSame($offered, $this->entry->hasChallenge());
    }

    /**
     * @return array<string, array{VerificationStatus, bool}>
     */
    public static function linkStatuses(): array
    {
        $rows = [];
        foreach (VerificationStatus::cases() as $status) {
            $rows[$status->value] = [$status, $status === VerificationStatus::Verified];
        }

        return $rows;
    }

    #[DataProvider('linkStatuses')]
    public function testAHeldLinkIsLiveOnlyWhileItWorksAndCheckingDoesNotUseItUp(
        VerificationStatus $status,
        bool $live
    ): void {
        $this->codes->answerLink(EmailSignIn::PURPOSE, self::TOKEN, $status, $this->subject);
        $this->entry->holdLinkToken(self::TOKEN);

        self::assertSame($live, $this->entry->isLinkLive());
        self::assertSame([EmailSignIn::PURPOSE . ':' . self::TOKEN], $this->codes->checkedLinks);
        self::assertSame([], $this->codes->usedLinks);
        self::assertSame([], $this->flow->completed);
    }

    public function testWithoutAHeldLinkNothingIsLiveOrChecked(): void
    {
        self::assertFalse($this->entry->isLinkLive());
        self::assertSame([], $this->codes->checkedLinks);
    }

    public function testFollowingALiveLinkFinishesTheFirstStepOfItsCustomerAndDropsTheLink(): void
    {
        $this->codes->answerLink(EmailSignIn::PURPOSE, self::TOKEN, VerificationStatus::Verified, $this->subject);
        $this->entry->holdLinkToken(self::TOKEN);

        $entry = $this->entry->followLink();

        self::assertSame(CodeEntryVerdict::Completed, $entry->getVerdict());
        self::assertSame($this->flow->outcome, $entry->getOutcome());
        self::assertSame(['42:email'], $this->flow->completed);
        self::assertSame([EmailSignIn::PURPOSE . ':' . self::TOKEN], $this->codes->usedLinks);
        self::assertNull($this->session->linkToken());
    }

    /**
     * @return array<string, array{VerificationStatus}>
     */
    public static function linksThatNoLongerWork(): array
    {
        $rows = [];
        foreach (VerificationStatus::cases() as $status) {
            if ($status !== VerificationStatus::Verified) {
                $rows[$status->value] = [$status];
            }
        }

        return $rows;
    }

    #[DataProvider('linksThatNoLongerWork')]
    public function testALinkThatNoLongerWorksIsAnsweredSoAndDropped(VerificationStatus $status): void
    {
        $this->codes->answerLink(EmailSignIn::PURPOSE, self::TOKEN, $status);
        $this->entry->holdLinkToken(self::TOKEN);

        self::assertSame(CodeEntryVerdict::LinkNoLongerWorks, $this->entry->followLink()->getVerdict());
        self::assertSame([], $this->flow->completed);
        self::assertNull($this->session->linkToken());
    }

    public function testFollowingWithoutAHeldLinkUsesNothing(): void
    {
        self::assertSame(CodeEntryVerdict::LinkNoLongerWorks, $this->entry->followLink()->getVerdict());
        self::assertSame([], $this->codes->usedLinks);
    }
}
