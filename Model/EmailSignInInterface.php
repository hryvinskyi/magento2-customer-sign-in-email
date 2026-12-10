<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

/**
 * Sends a sign-in code, with a one-click link to the same challenge, to the address a visitor types
 *
 * Whether an account exists for the address is never told: a request that is not refused is answered the same way
 * for any address.
 */
interface EmailSignInInterface
{
    /**
     * What the codes are issued for in the code store
     */
    public const PURPOSE = 'customer_sign_in_email';

    /**
     * How many entries a code allows
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * Send a sign-in code to the account of an address, when there is one, and wait for it in the session
     *
     * The address is trimmed and lower-cased, so it is looked up and counted the same however it was typed.
     *
     * @param string $address The address as the visitor typed it
     * @param string $clientAddress The network address of the client that asks
     * @return CodeRequest
     * @phpstan-impure
     */
    public function requestCode(string $address, string $clientAddress): CodeRequest;
}
