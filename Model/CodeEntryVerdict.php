<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

/**
 * What an entered code, or a followed sign-in link, led to
 *
 * The set is closed: the page that took the entry answers exactly one of these.
 */
enum CodeEntryVerdict: string
{
    /**
     * The code or link proved the address; the sign-in's first step finished, and its outcome says what follows
     */
    case Completed = 'completed';

    /**
     * The code is not the one sent; it allows more entries
     */
    case WrongCode = 'wrong_code';

    /**
     * The code is not the one sent, and that was its last allowed entry
     */
    case NoAttemptsLeft = 'no_attempts_left';

    /**
     * The code no longer works: used, expired, out of entries, or none was requested in this session
     */
    case CodeNoLongerWorks = 'code_no_longer_works';

    /**
     * The sign-in link no longer works: used, expired, or none was opened in this session
     */
    case LinkNoLongerWorks = 'link_no_longer_works';

    /**
     * The wrong codes the address may have within an hour are spent; the code was not compared, and is forgotten
     */
    case TooManyWrongCodes = 'too_many_wrong_codes';
}
