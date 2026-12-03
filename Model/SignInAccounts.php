<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Finds the account an email address may sign in to on a website
 *
 * An account that still waits for its address to be confirmed cannot sign in, so it is not found either.
 */
class SignInAccounts
{
    /**
     * @param CustomerRepositoryInterface $customers
     * @param AccountManagementInterface $accounts
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly AccountManagementInterface $accounts
    ) {
    }

    /**
     * Find the account of an address on a website
     *
     * @param string $email
     * @param int $websiteId
     * @return CustomerInterface|null
     */
    public function find(string $email, int $websiteId): ?CustomerInterface
    {
        try {
            $customer = $this->customers->get($email, $websiteId);
        } catch (NoSuchEntityException) {
            return null;
        }
        $customerId = (int)$customer->getId();
        if ($this->accounts->getConfirmationStatus($customerId)
            === AccountManagementInterface::ACCOUNT_CONFIRMATION_REQUIRED
        ) {
            return null;
        }

        return $customer;
    }
}
