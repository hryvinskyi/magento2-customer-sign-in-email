<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\CustomerSignInEmail\Model\Data\CodeEntry;

/**
 * Finishes the first step of a sign-in with the code a visitor enters from their email
 *
 * A decoy, kept for an address without an account, is answered entry by entry as a real code is and never finishes
 * anything.
 */
interface CodeSignInInterface
{
    /**
     * Whether the session waits for a code, real or decoy
     *
     * @return bool
     */
    public function hasChallenge(): bool;

    /**
     * Take a code the visitor entered
     *
     * @param string $code
     * @return CodeEntry
     * @phpstan-impure
     */
    public function enterCode(string $code): CodeEntry;
}
