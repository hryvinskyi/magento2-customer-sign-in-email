<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

/**
 * How a request for a sign-in code by email was answered
 *
 * The set is closed. Whether an account exists for the address is never part of the answer: a request for any
 * address that is not refused is Accepted.
 */
enum CodeRequest: string
{
    /**
     * The request was taken; a code went to the address when an account that can sign in has it
     */
    case Accepted = 'accepted';

    /**
     * Too many codes were requested for the address or from the client lately; nothing was sent
     */
    case Throttled = 'throttled';

    /**
     * The wrong codes the address may have within an hour are spent; nothing was counted or sent
     */
    case TooManyWrongCodes = 'too_many_wrong_codes';

    /**
     * Email sign-in is switched off for the website; nothing was counted or sent
     */
    case Unavailable = 'unavailable';

    /**
     * No address was given; nothing was counted or sent
     */
    case NoAddress = 'no_address';
}
