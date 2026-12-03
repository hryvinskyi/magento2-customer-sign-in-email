<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInEmail\Model\Data\CodeEntry;

/**
 * Creates what each kind of code entry led to
 */
interface CodeEntryFactoryInterface
{
    /**
     * The first step finished
     *
     * @param SignInOutcomeInterface $outcome
     * @return CodeEntry
     */
    public function completed(SignInOutcomeInterface $outcome): CodeEntry;

    /**
     * A wrong code that allows more entries
     *
     * @param int $attemptsLeft
     * @return CodeEntry
     */
    public function wrongCode(int $attemptsLeft): CodeEntry;

    /**
     * A wrong code on its last allowed entry
     *
     * @return CodeEntry
     */
    public function noAttemptsLeft(): CodeEntry;

    /**
     * A code that no longer works
     *
     * @return CodeEntry
     */
    public function codeNoLongerWorks(): CodeEntry;

    /**
     * A sign-in link that no longer works
     *
     * @return CodeEntry
     */
    public function linkNoLongerWorks(): CodeEntry;

    /**
     * A code refused because the address has no wrong codes left within the hour
     *
     * @return CodeEntry
     */
    public function tooManyWrongCodes(): CodeEntry;
}
