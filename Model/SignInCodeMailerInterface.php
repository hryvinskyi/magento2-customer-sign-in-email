<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\VerificationCode\Api\Data\IssuedCodeInterface;
use Magento\Customer\Api\Data\CustomerInterface;

/**
 * Delivers a sign-in code and its one-click link to the customer's address
 */
interface SignInCodeMailerInterface
{
    /**
     * Send the code and the link of a challenge to the customer
     *
     * A message that cannot be sent is logged and dropped: the visitor's answer never tells whether one went out.
     *
     * @param CustomerInterface $customer
     * @param IssuedCodeInterface $issued
     * @param int $lifetimeMinutes How long the code and the link work
     * @param int $storeId The store view whose wording and address the message carries
     * @return void
     */
    public function send(
        CustomerInterface $customer,
        IssuedCodeInterface $issued,
        int $lifetimeMinutes,
        int $storeId
    ): void;
}
