<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake;

use Hryvinskyi\VerificationCode\Api\Data\IssuedCodeInterface;

/**
 * A code just issued, with the values the test gave it
 */
class IssuedCodeFake implements IssuedCodeInterface
{
    /**
     * @param string $challengeId
     * @param string $code
     * @param string|null $linkToken
     */
    public function __construct(
        private readonly string $challengeId,
        private readonly string $code,
        private readonly ?string $linkToken
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getChallengeId(): string
    {
        return $this->challengeId;
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLinkToken(): ?string
    {
        return $this->linkToken;
    }

    /**
     * @inheritDoc
     */
    public function getExpiresAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-02 10:10:00', new \DateTimeZone('UTC'));
    }
}
