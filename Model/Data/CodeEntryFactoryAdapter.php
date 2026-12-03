<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model\Data;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryFactoryInterface;
use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryVerdict;

/**
 * Creates each kind of code entry through the factory Magento generates for it
 */
class CodeEntryFactoryAdapter implements CodeEntryFactoryInterface
{
    /**
     * @param CodeEntryFactory $entries
     */
    public function __construct(private readonly CodeEntryFactory $entries)
    {
    }

    /**
     * @inheritDoc
     */
    public function completed(SignInOutcomeInterface $outcome): CodeEntry
    {
        return $this->create(CodeEntryVerdict::Completed, 0, $outcome);
    }

    /**
     * @inheritDoc
     */
    public function wrongCode(int $attemptsLeft): CodeEntry
    {
        return $this->create(CodeEntryVerdict::WrongCode, $attemptsLeft, null);
    }

    /**
     * @inheritDoc
     */
    public function noAttemptsLeft(): CodeEntry
    {
        return $this->create(CodeEntryVerdict::NoAttemptsLeft, 0, null);
    }

    /**
     * @inheritDoc
     */
    public function codeNoLongerWorks(): CodeEntry
    {
        return $this->create(CodeEntryVerdict::CodeNoLongerWorks, 0, null);
    }

    /**
     * @inheritDoc
     */
    public function linkNoLongerWorks(): CodeEntry
    {
        return $this->create(CodeEntryVerdict::LinkNoLongerWorks, 0, null);
    }

    /**
     * @inheritDoc
     */
    public function tooManyWrongCodes(): CodeEntry
    {
        return $this->create(CodeEntryVerdict::TooManyWrongCodes, 0, null);
    }

    /**
     * Create one code entry
     *
     * @param CodeEntryVerdict $verdict
     * @param int $attemptsLeft
     * @param SignInOutcomeInterface|null $outcome
     * @return CodeEntry
     */
    private function create(CodeEntryVerdict $verdict, int $attemptsLeft, ?SignInOutcomeInterface $outcome): CodeEntry
    {
        return $this->entries->create([
            'verdict' => $verdict,
            'attemptsLeft' => $attemptsLeft,
            'outcome' => $outcome,
        ]);
    }
}
