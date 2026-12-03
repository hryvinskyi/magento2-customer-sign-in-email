<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model\Data;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryVerdict;

/**
 * What an entered code or a followed sign-in link led to, with what the page needs to answer it
 */
class CodeEntry
{
    /**
     * @param CodeEntryVerdict $verdict
     * @param int $attemptsLeft How many more entries the code allows; above 0 only for a wrong code
     * @param SignInOutcomeInterface|null $outcome The outcome of the finished first step; set only when completed
     */
    public function __construct(
        private readonly CodeEntryVerdict $verdict,
        private readonly int $attemptsLeft,
        private readonly ?SignInOutcomeInterface $outcome
    ) {
    }

    /**
     * Get what the entry led to
     *
     * @return CodeEntryVerdict
     */
    public function getVerdict(): CodeEntryVerdict
    {
        return $this->verdict;
    }

    /**
     * Get how many more entries the code allows
     *
     * @return int
     */
    public function getAttemptsLeft(): int
    {
        return $this->attemptsLeft;
    }

    /**
     * Get the outcome of the finished first step
     *
     * @return SignInOutcomeInterface|null
     */
    public function getOutcome(): ?SignInOutcomeInterface
    {
        return $this->outcome;
    }
}
