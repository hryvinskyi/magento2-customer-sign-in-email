<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Bounds how many wrong codes one address may have within any hour, across every code sent to it
 *
 * Each code allows a few entries, and a new code can be requested every few minutes, so without this bound an address
 * could be guessed at all day. The budget is kept per address as it is counted, lower-cased, whether or not an account
 * has it: a decoy spends it the same way, so being refused tells nothing about the account. It is a sliding window, so
 * a burst at the end of one hour and another at the start of the next are counted together. When the counters cannot
 * count, the budget is never spent and the per-code entries still bound the guessing.
 */
class WrongCodeBudget
{
    private const BUCKET = 'customer_sign_in_email_wrong';
    private const WINDOW_SECONDS = 3600;

    /**
     * @param RuleRateLimiterInterface $limiter
     * @param RateLimitRuleFactoryInterface $rules
     * @param EmailSignInConfigInterface $config
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        private readonly RuleRateLimiterInterface $limiter,
        private readonly RateLimitRuleFactoryInterface $rules,
        private readonly EmailSignInConfigInterface $config,
        private readonly StoreManagerInterface $stores
    ) {
    }

    /**
     * Whether the address has no wrong codes left within the hour, without counting anything
     *
     * @param string $address The address as it is counted
     * @return bool
     */
    public function isSpent(string $address): bool
    {
        return $this->limiter->consume($this->rule(), $address, 0)->getRemaining() === 0;
    }

    /**
     * Count one wrong code entered for the address
     *
     * @param string $address The address as it is counted
     * @return void
     */
    public function countWrongCode(string $address): void
    {
        $this->limiter->consume($this->rule(), $address);
    }

    /**
     * The budget of the current website
     *
     * @return RateLimitRuleInterface
     */
    private function rule(): RateLimitRuleInterface
    {
        return $this->rules->create(
            RateLimitRuleInterface::SLIDING_WINDOW,
            self::BUCKET,
            $this->config->wrongCodesPerHour((int)$this->stores->getStore()->getWebsiteId()),
            self::WINDOW_SECONDS
        );
    }
}
