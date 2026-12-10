<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

/**
 * Bounds how many wrong codes one address may have within any hour, across every code sent to it
 */
interface WrongCodeBudgetInterface
{
    /**
     * Whether the address has no wrong codes left within the hour, without counting anything
     *
     * @param string $address The address as it is counted
     * @return bool
     */
    public function isSpent(string $address): bool;

    /**
     * Count one wrong code entered for the address
     *
     * @param string $address The address as it is counted
     * @return void
     */
    public function countWrongCode(string $address): void;
}
