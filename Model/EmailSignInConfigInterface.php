<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

/**
 * The settings of email sign-in
 */
interface EmailSignInConfigInterface
{
    /**
     * Whether email sign-in is switched on for a website
     *
     * @param int $websiteId
     * @return bool
     */
    public function isEnabled(int $websiteId): bool;

    /**
     * Get how long a code and its link work
     *
     * @param int $websiteId
     * @return int Minutes, at least 1
     */
    public function codeLifetimeMinutes(int $websiteId): int;

    /**
     * Get how many wrong codes one address may have within any hour, across every code sent to it
     *
     * @param int $websiteId
     * @return int At least 1
     */
    public function wrongCodesPerHour(int $websiteId): int;

    /**
     * Get the email template the code is sent with
     *
     * @param int $storeId
     * @return string
     */
    public function template(int $storeId): string;

    /**
     * Get the sender identity the code is sent from
     *
     * @param int $storeId
     * @return string
     */
    public function senderIdentity(int $storeId): string;
}
