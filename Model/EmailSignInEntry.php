<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInEmail\Model\Data\CodeEntry;
use Hryvinskyi\VerificationCode\Api\Data\VerificationResultInterface;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;

/**
 * Takes the code a visitor enters, or the sign-in link they open, and finishes the first step of the sign-in with it
 *
 * The code store decides whether a code or a link works, and uses it up. A code or link that works finishes the
 * first step for the customer it was sent to, while that account still has the address it was sent to; the sign-in
 * then decides whether a second step follows. Once the address has changed, or the account is gone, it is answered
 * as a code or link that no longer works, without telling why. A decoy is
 * answered entry by entry and over time as a real code is, and never finishes anything. Every wrong code, real or
 * decoy, is counted for the address it was requested for; once the address has no wrong codes left within the hour,
 * an entry is refused before it is compared, the right code included, and the awaited code is forgotten. A link is
 * held in the session and only checked when its confirmation page is shown; it is used, and dropped, only when that
 * page's button is pressed.
 */
class EmailSignInEntry implements CodeSignInInterface, LinkSignInInterface
{
    /**
     * @param VerificationCodesInterface $codes
     * @param ChallengeSessionInterface $session
     * @param SignInFlowInterface $flow
     * @param CodeEntryFactoryInterface $entries
     * @param UtcClockInterface $clock
     * @param WrongCodeBudgetInterface $wrongCodes
     * @param AddressBoundSubjectInterface $subjects
     */
    public function __construct(
        private readonly VerificationCodesInterface $codes,
        private readonly ChallengeSessionInterface $session,
        private readonly SignInFlowInterface $flow,
        private readonly CodeEntryFactoryInterface $entries,
        private readonly UtcClockInterface $clock,
        private readonly WrongCodeBudgetInterface $wrongCodes,
        private readonly AddressBoundSubjectInterface $subjects
    ) {
    }

    /**
     * @inheritDoc
     */
    public function hasChallenge(): bool
    {
        return $this->session->challengeId() !== null || $this->session->decoyEntriesLeft() !== null;
    }

    /**
     * @inheritDoc
     */
    public function enterCode(string $code): CodeEntry
    {
        $address = $this->session->awaitedAddress();
        if ($address !== null && $this->wrongCodes->isSpent($address)) {
            $this->session->forgetChallenge();
            return $this->entries->tooManyWrongCodes();
        }
        $challengeId = $this->session->challengeId();
        if ($challengeId !== null) {
            return $this->answerCode($this->codes->verify($challengeId, $code), $address);
        }

        return $this->answerDecoy($address);
    }

    /**
     * @inheritDoc
     */
    public function holdLinkToken(string $token): void
    {
        if ($token === '') {
            $this->session->forgetLinkToken();
            return;
        }
        $this->session->keepLinkToken($token);
    }

    /**
     * @inheritDoc
     */
    public function isLinkLive(): bool
    {
        return $this->heldLinkCustomerId() !== null;
    }

    /**
     * @inheritDoc
     */
    public function heldLinkCustomerId(): ?int
    {
        $token = $this->session->linkToken();
        if ($token === null) {
            return null;
        }

        return $this->verifiedCustomerId($this->codes->checkLinkToken(EmailSignInInterface::PURPOSE, $token));
    }

    /**
     * @inheritDoc
     */
    public function followLink(): CodeEntry
    {
        $token = $this->session->linkToken();
        $this->session->forgetLinkToken();
        if ($token === null) {
            return $this->entries->linkNoLongerWorks();
        }
        $result = $this->codes->verifyLinkToken(EmailSignInInterface::PURPOSE, $token);
        $customerId = $this->verifiedCustomerId($result);
        if ($customerId === null) {
            return $this->entries->linkNoLongerWorks();
        }

        return $this->entries->completed($this->flow->completeFirstStep($customerId, EmailMethod::CODE));
    }

    /**
     * Answer the code store's verdict on an entered code
     *
     * @param VerificationResultInterface $result
     * @param string|null $address The address the code was requested for
     * @return CodeEntry
     */
    private function answerCode(VerificationResultInterface $result, ?string $address): CodeEntry
    {
        if ($result->getStatus() === VerificationStatus::Wrong) {
            return $this->wrong($result->getAttemptsLeft(), $address);
        }
        $this->session->forgetChallenge();
        $customerId = $this->verifiedCustomerId($result);
        if ($customerId === null) {
            return $this->entries->codeNoLongerWorks();
        }

        return $this->entries->completed($this->flow->completeFirstStep($customerId, EmailMethod::CODE));
    }

    /**
     * Answer an entry for the decoy the session waits for, as the code store answers a wrong code
     *
     * @param string|null $address The address the decoy was requested for
     * @return CodeEntry
     */
    private function answerDecoy(?string $address): CodeEntry
    {
        $entriesLeft = $this->session->decoyEntriesLeft();
        $expiresAt = $this->session->decoyExpiresAt();
        if ($entriesLeft === null
            || $expiresAt === null
            || $entriesLeft <= 0
            || $this->clock->now() >= $expiresAt
        ) {
            $this->session->forgetChallenge();
            return $this->entries->codeNoLongerWorks();
        }
        $this->session->keepDecoy($entriesLeft - 1, $expiresAt, (string)$address);

        return $this->wrong($entriesLeft - 1, $address);
    }

    /**
     * A wrong code, counted for its address and told apart by whether it used the last entry
     *
     * @param int $attemptsLeft
     * @param string|null $address The address the code was requested for; a session kept without one counts nothing
     * @return CodeEntry
     */
    private function wrong(int $attemptsLeft, ?string $address): CodeEntry
    {
        if ($address !== null) {
            $this->wrongCodes->countWrongCode($address);
        }

        return $attemptsLeft > 0 ? $this->entries->wrongCode($attemptsLeft) : $this->entries->noAttemptsLeft();
    }

    /**
     * The customer a code or link was verified for, while the account still has the address it was sent to
     *
     * @param VerificationResultInterface $result
     * @return int|null Null when it was not verified, or the account's address has changed since
     */
    private function verifiedCustomerId(VerificationResultInterface $result): ?int
    {
        $subject = $result->getSubject();
        if ($result->getStatus() !== VerificationStatus::Verified || $subject === null) {
            return null;
        }

        return $this->subjects->accountOf($subject);
    }
}
