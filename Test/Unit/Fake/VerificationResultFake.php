<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake;

use Hryvinskyi\VerificationCode\Api\Data\VerificationResultInterface;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;

/**
 * An answer to a code or a link token, as the test scripts it
 */
class VerificationResultFake implements VerificationResultInterface
{
    /**
     * @param VerificationStatus $status
     * @param string|null $subject
     * @param int $attemptsLeft
     */
    public function __construct(
        private readonly VerificationStatus $status,
        private readonly ?string $subject,
        private readonly int $attemptsLeft
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): VerificationStatus
    {
        return $this->status;
    }

    /**
     * @inheritDoc
     */
    public function getSubject(): ?string
    {
        return $this->subject;
    }

    /**
     * @inheritDoc
     */
    public function getAttemptsLeft(): int
    {
        return $this->attemptsLeft;
    }
}
