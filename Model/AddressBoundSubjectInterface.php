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
 * Whom a sign-in code is issued for: an account at the address the code is sent to
 *
 * A code or link signs in only while the account still has that address.
 */
interface AddressBoundSubjectInterface
{
    /**
     * The subject a code for an account is issued for
     *
     * @param CustomerInterface $customer
     * @return string
     */
    public function of(CustomerInterface $customer): string;

    /**
     * The account a verified subject signs into, while it still has the address the code was sent to
     *
     * @param string $subject
     * @return int|null Null for a subject of another shape, an account that is gone, or one whose address changed
     */
    public function accountOf(string $subject): ?int;
}
