<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake;

use Hryvinskyi\VerificationCode\Api\Data\IssuedCodeInterface;
use Hryvinskyi\VerificationCode\Api\Data\VerificationResultInterface;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;

/**
 * Issues numbered challenges and answers each code or link token with the result the test scripted for it
 *
 * A challenge or a token the test scripted nothing for is unknown.
 */
class VerificationCodesFake implements VerificationCodesInterface
{
    /**
     * @var list<array{purpose: string, subject: string, digits: int, lifetime: int, maxAttempts: int, link: bool}>
     */
    public array $issued = [];

    /**
     * @var list<IssuedCodeInterface> What each issue returned, in order
     */
    public array $returned = [];

    /**
     * @var array<string, VerificationResultInterface> By challenge id
     */
    public array $codeResults = [];

    /**
     * @var array<string, VerificationResultInterface> By purpose and token, joined with a colon
     */
    public array $linkResults = [];

    /**
     * @var list<string> Challenge ids and codes that were verified, as `id:code`
     */
    public array $verified = [];

    /**
     * @var list<string> Purposes and tokens that were checked, as `purpose:token`
     */
    public array $checkedLinks = [];

    /**
     * @var list<string> Purposes and tokens that were used, as `purpose:token`
     */
    public array $usedLinks = [];

    /**
     * Script the answer to a status for a challenge's code
     *
     * @param string $challengeId
     * @param VerificationStatus $status
     * @param string|null $subject
     * @param int $attemptsLeft
     * @return void
     */
    public function answerCode(
        string $challengeId,
        VerificationStatus $status,
        ?string $subject = null,
        int $attemptsLeft = 0
    ): void {
        $this->codeResults[$challengeId] = new VerificationResultFake($status, $subject, $attemptsLeft);
    }

    /**
     * Script the answer for a link token
     *
     * @param string $purpose
     * @param string $token
     * @param VerificationStatus $status
     * @param string|null $subject
     * @return void
     */
    public function answerLink(
        string $purpose,
        string $token,
        VerificationStatus $status,
        ?string $subject = null
    ): void {
        $this->linkResults[$purpose . ':' . $token] = new VerificationResultFake($status, $subject, 0);
    }

    /**
     * @inheritDoc
     */
    public function issue(
        string $purpose,
        string $subject,
        int $digits,
        int $lifetimeSeconds,
        int $maxAttempts,
        bool $withLinkToken
    ): IssuedCodeInterface {
        $this->issued[] = [
            'purpose' => $purpose,
            'subject' => $subject,
            'digits' => $digits,
            'lifetime' => $lifetimeSeconds,
            'maxAttempts' => $maxAttempts,
            'link' => $withLinkToken,
        ];
        $number = count($this->issued);
        $issued = new IssuedCodeFake(
            'challenge-' . $number,
            sprintf('%06d', $number),
            $withLinkToken ? 'token-' . $number : null
        );
        $this->returned[] = $issued;

        return $issued;
    }

    /**
     * @inheritDoc
     */
    public function verify(string $challengeId, string $code): VerificationResultInterface
    {
        $this->verified[] = $challengeId . ':' . $code;

        return $this->codeResults[$challengeId] ?? new VerificationResultFake(VerificationStatus::Unknown, null, 0);
    }

    /**
     * @inheritDoc
     */
    public function checkLinkToken(string $purpose, string $token): VerificationResultInterface
    {
        $this->checkedLinks[] = $purpose . ':' . $token;

        return $this->linkResults[$purpose . ':' . $token]
            ?? new VerificationResultFake(VerificationStatus::Unknown, null, 0);
    }

    /**
     * @inheritDoc
     */
    public function verifyLinkToken(string $purpose, string $token): VerificationResultInterface
    {
        $this->usedLinks[] = $purpose . ':' . $token;

        return $this->linkResults[$purpose . ':' . $token]
            ?? new VerificationResultFake(VerificationStatus::Unknown, null, 0);
    }

    /**
     * @inheritDoc
     */
    public function invalidate(string $purpose, string $subject): void
    {
    }
}
