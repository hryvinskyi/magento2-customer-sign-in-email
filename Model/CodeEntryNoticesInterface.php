<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Magento\Framework\Phrase;

/**
 * The sentences a visitor is told when an entered code or a followed sign-in link does not work, each translated
 */
interface CodeEntryNoticesInterface
{
    /**
     * Why an entered code or a followed link did not finish the first step
     *
     * @param CodeEntryVerdict $verdict Any verdict but CodeEntryVerdict::Completed
     * @param int $attemptsLeft How many more entries the code allows
     * @return Phrase
     * @throws \LogicException For CodeEntryVerdict::Completed, which is no refusal
     */
    public function entryRefused(CodeEntryVerdict $verdict, int $attemptsLeft): Phrase;
}
