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
 * Finishes the first step of a sign-in with the one-click link of an email
 *
 * Opening the link only holds its token in the session; the link is checked when its confirmation page is shown, and
 * used, and dropped, only when that page's button is pressed.
 */
interface LinkSignInInterface
{
    /**
     * Hold the token of a sign-in link the visitor opened; an empty token drops the held one
     *
     * @param string $token
     * @return void
     */
    public function holdLinkToken(string $token): void;

    /**
     * Whether the held sign-in link still works, without using it
     *
     * @return bool
     */
    public function isLinkLive(): bool;

    /**
     * Get the customer the held sign-in link signs into, without using it
     *
     * @return int|null Null when no link is held, or the held one no longer works
     */
    public function heldLinkCustomerId(): ?int;

    /**
     * Use the held sign-in link; it is dropped whether it worked or not
     *
     * @return CodeEntry
     */
    public function followLink(): CodeEntry;
}
