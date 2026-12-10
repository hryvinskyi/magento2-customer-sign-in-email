<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Magento\Customer\Api\Data\CustomerInterface;

/**
 * Finds the account an email address may sign in to on a website
 */
interface SignInAccountsInterface
{
    /**
     * Find the account of an address on a website
     *
     * @param string $email
     * @param int $websiteId
     * @return CustomerInterface|null Null when no account has the address, or the account cannot sign in yet
     */
    public function find(string $email, int $websiteId): ?CustomerInterface;
}
