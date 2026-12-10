<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

/**
 * Bounds how many sign-in codes are requested for one address and from one client
 */
interface RequestThrottleInterface
{
    /**
     * Count one request, and tell whether it may go on
     *
     * @param string $address The address a code is requested for, as it is counted
     * @param string $clientAddress The network address of the client that asks
     * @return bool
     */
    public function allows(string $address, string $clientAddress): bool;
}
