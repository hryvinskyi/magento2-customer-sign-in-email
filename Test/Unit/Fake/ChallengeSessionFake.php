<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInEmail\Model\ChallengeSessionInterface;

/**
 * A session held in memory
 */
class ChallengeSessionFake implements ChallengeSessionInterface
{
    /**
     * @var string|null
     */
    public ?string $challengeId = null;

    /**
     * @var int|null
     */
    public ?int $decoyEntriesLeft = null;

    /**
     * @var \DateTimeImmutable|null
     */
    public ?\DateTimeImmutable $decoyExpiresAt = null;

    /**
     * @var string|null
     */
    public ?string $awaitedAddress = null;

    /**
     * @var string|null
     */
    public ?string $linkToken = null;

    /**
     * @inheritDoc
     */
    public function keepChallenge(string $challengeId, string $address): void
    {
        $this->forgetChallenge();
        $this->challengeId = $challengeId;
        $this->awaitedAddress = $address;
    }

    /**
     * @inheritDoc
     */
    public function keepDecoy(int $entriesLeft, \DateTimeImmutable $expiresAt, string $address): void
    {
        $this->forgetChallenge();
        $this->decoyEntriesLeft = $entriesLeft;
        $this->decoyExpiresAt = $expiresAt;
        $this->awaitedAddress = $address;
    }

    /**
     * @inheritDoc
     */
    public function awaitedAddress(): ?string
    {
        return $this->awaitedAddress === '' ? null : $this->awaitedAddress;
    }

    /**
     * @inheritDoc
     */
    public function challengeId(): ?string
    {
        return $this->challengeId;
    }

    /**
     * @inheritDoc
     */
    public function decoyEntriesLeft(): ?int
    {
        return $this->decoyEntriesLeft;
    }

    /**
     * @inheritDoc
     */
    public function decoyExpiresAt(): ?\DateTimeImmutable
    {
        return $this->decoyExpiresAt;
    }

    /**
     * @inheritDoc
     */
    public function forgetChallenge(): void
    {
        $this->challengeId = null;
        $this->decoyEntriesLeft = null;
        $this->decoyExpiresAt = null;
        $this->awaitedAddress = null;
    }

    /**
     * @inheritDoc
     */
    public function keepLinkToken(string $token): void
    {
        $this->linkToken = $token;
    }

    /**
     * @inheritDoc
     */
    public function linkToken(): ?string
    {
        return $this->linkToken;
    }

    /**
     * @inheritDoc
     */
    public function forgetLinkToken(): void
    {
        $this->linkToken = null;
    }
}
