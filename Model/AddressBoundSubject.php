<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Whom a sign-in code is issued for: an account at the address the code is sent to
 *
 * The subject is the account's id and a hash of its lower-cased address, keyed with the deployment's key, so the code
 * store never holds the address and the hash cannot be matched against a list of addresses. A code or link signs in
 * only while the account still has that address: once the address changes, or the account is gone, it no longer
 * works.
 */
class AddressBoundSubject
{
    private const SEPARATOR = ':';

    /**
     * @param CustomerRepositoryInterface $customers
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * The subject a code for an account is issued for
     *
     * @param CustomerInterface $customer
     * @return string
     */
    public function of(CustomerInterface $customer): string
    {
        return (int)$customer->getId() . self::SEPARATOR . $this->fingerprint((string)$customer->getEmail());
    }

    /**
     * The account a verified subject signs into, while it still has the address the code was sent to
     *
     * @param string $subject
     * @return int|null Null for a subject of another shape, an account that is gone, or one whose address changed
     */
    public function accountOf(string $subject): ?int
    {
        $parts = explode(self::SEPARATOR, $subject, 2);
        if (count($parts) !== 2 || !ctype_digit($parts[0])) {
            return null;
        }
        $customerId = (int)$parts[0];
        try {
            $email = (string)$this->customers->getById($customerId)->getEmail();
        } catch (NoSuchEntityException) {
            return null;
        }

        return hash_equals($this->fingerprint($email), $parts[1]) ? $customerId : null;
    }

    /**
     * A keyed hash of an address as it is counted, lower-cased
     *
     * @param string $email
     * @return string
     */
    private function fingerprint(string $email): string
    {
        return $this->encryptor->hash(mb_strtolower(trim($email)));
    }
}
