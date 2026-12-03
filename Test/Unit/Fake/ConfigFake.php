<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInConfigInterface;

/**
 * Email sign-in settings the test sets, the same for every website and store view
 */
class ConfigFake implements EmailSignInConfigInterface
{
    /**
     * @param bool $enabled
     * @param int $lifetimeMinutes
     * @param int $wrongCodesPerHour
     */
    public function __construct(
        public bool $enabled = true,
        public int $lifetimeMinutes = 10,
        public int $wrongCodesPerHour = 10
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->enabled;
    }

    /**
     * @inheritDoc
     */
    public function codeLifetimeMinutes(int $websiteId): int
    {
        return $this->lifetimeMinutes;
    }

    /**
     * @inheritDoc
     */
    public function wrongCodesPerHour(int $websiteId): int
    {
        return $this->wrongCodesPerHour;
    }

    /**
     * @inheritDoc
     */
    public function template(int $storeId): string
    {
        return 'customer_sign_in_email_template';
    }

    /**
     * @inheritDoc
     */
    public function senderIdentity(int $storeId): string
    {
        return 'general';
    }
}
