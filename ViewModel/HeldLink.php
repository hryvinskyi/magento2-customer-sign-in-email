<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\ViewModel;

use Hryvinskyi\CustomerSignInEmail\Model\LinkSignInInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The account the sign-in link held in the session signs into, as the confirmation page names it
 *
 * Anybody can send a visitor their own sign-in link, so the page names the account before its button signs into it.
 * The address is shown in full: a masked form can be matched by an address chosen for it, and whoever holds the link
 * can sign in and read the address anyway. It depends on the visitor's session, so the page that prints it is never
 * stored by the full-page cache.
 */
class HeldLink implements ArgumentInterface
{
    /**
     * @param LinkSignInInterface $entry
     * @param CustomerRepositoryInterface $customers
     */
    public function __construct(
        private readonly LinkSignInInterface $entry,
        private readonly CustomerRepositoryInterface $customers
    ) {
    }

    /**
     * Get the address of the account the held link signs into
     *
     * @return string|null Null when no live link is held, or its account no longer exists
     */
    public function getAddress(): ?string
    {
        $customerId = $this->entry->heldLinkCustomerId();
        if ($customerId === null) {
            return null;
        }
        try {
            $email = $this->customers->getById($customerId)->getEmail();
        } catch (NoSuchEntityException) {
            return null;
        }

        return $email === '' ? null : $email;
    }
}
