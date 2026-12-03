<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;

/**
 * Bounds how many sign-in codes are requested for one address and from one client
 *
 * Three per address within any 15 minutes, so a mailbox cannot be flooded, and twenty per client network within any
 * hour, so one client cannot spread requests over many addresses. Both are sliding windows: a fixed window would let
 * a burst at the end of one window and another at the start of the next through. A request the first limit refuses
 * is not counted against the second.
 */
class RequestThrottle
{
    private const ADDRESS_BUCKET = 'customer_sign_in_email_address';
    private const ADDRESS_LIMIT = 3;
    private const ADDRESS_WINDOW_SECONDS = 900;
    private const CLIENT_BUCKET = 'customer_sign_in_email_client';
    private const CLIENT_LIMIT = 20;
    private const CLIENT_WINDOW_SECONDS = 3600;

    /**
     * @param RuleRateLimiterInterface $limiter
     * @param RateLimitRuleFactoryInterface $rules
     * @param ClientAddressKeyInterface $clientKeys
     */
    public function __construct(
        private readonly RuleRateLimiterInterface $limiter,
        private readonly RateLimitRuleFactoryInterface $rules,
        private readonly ClientAddressKeyInterface $clientKeys
    ) {
    }

    /**
     * Count one request, and tell whether it may go on
     *
     * @param string $address The address a code is requested for, as it is counted
     * @param string $clientAddress The network address of the client that asks
     * @return bool
     */
    public function allows(string $address, string $clientAddress): bool
    {
        $perAddress = $this->rules->create(
            RateLimitRuleInterface::SLIDING_WINDOW,
            self::ADDRESS_BUCKET,
            self::ADDRESS_LIMIT,
            self::ADDRESS_WINDOW_SECONDS
        );
        if ($this->limiter->consume($perAddress, $address)->getGranted() === 0) {
            return false;
        }
        $perClient = $this->rules->create(
            RateLimitRuleInterface::SLIDING_WINDOW,
            self::CLIENT_BUCKET,
            self::CLIENT_LIMIT,
            self::CLIENT_WINDOW_SECONDS
        );

        return $this->limiter->consume($perClient, $this->clientKeys->of($clientAddress))->getGranted() > 0;
    }
}
