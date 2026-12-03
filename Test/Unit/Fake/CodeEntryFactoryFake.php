<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryFactoryInterface;
use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryVerdict;
use Hryvinskyi\CustomerSignInEmail\Model\Data\CodeEntry;

/**
 * Creates code entries as plain values
 */
class CodeEntryFactoryFake implements CodeEntryFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function completed(SignInOutcomeInterface $outcome): CodeEntry
    {
        return new CodeEntry(CodeEntryVerdict::Completed, 0, $outcome);
    }

    /**
     * @inheritDoc
     */
    public function wrongCode(int $attemptsLeft): CodeEntry
    {
        return new CodeEntry(CodeEntryVerdict::WrongCode, $attemptsLeft, null);
    }

    /**
     * @inheritDoc
     */
    public function noAttemptsLeft(): CodeEntry
    {
        return new CodeEntry(CodeEntryVerdict::NoAttemptsLeft, 0, null);
    }

    /**
     * @inheritDoc
     */
    public function codeNoLongerWorks(): CodeEntry
    {
        return new CodeEntry(CodeEntryVerdict::CodeNoLongerWorks, 0, null);
    }

    /**
     * @inheritDoc
     */
    public function linkNoLongerWorks(): CodeEntry
    {
        return new CodeEntry(CodeEntryVerdict::LinkNoLongerWorks, 0, null);
    }

    /**
     * @inheritDoc
     */
    public function tooManyWrongCodes(): CodeEntry
    {
        return new CodeEntry(CodeEntryVerdict::TooManyWrongCodes, 0, null);
    }
}
