<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Integration\Fixture;

use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignIn;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInEntry;
use Hryvinskyi\CustomerSignInEmail\Model\RequestThrottle;
use Hryvinskyi\CustomerSignInEmail\Model\WrongCodeBudget;
use Hryvinskyi\RateLimit\Model\RuleRateLimiter;
use Hryvinskyi\VerificationCode\Model\VerificationCodes;

/**
 * Sets the time an email sign-in runs at
 *
 * The shared services an email sign-in reaches the clock through keep the clock they were built with, so they are
 * dropped each time the time is set and built again with the new one.
 */
class Time
{
    /**
     * Shared services that hold the clock, directly or through another of them
     */
    private const HOLDERS = [
        VerificationCodes::class,
        RuleRateLimiter::class,
        RequestThrottle::class,
        WrongCodeBudget::class,
        EmailSignIn::class,
        EmailSignInEntry::class,
    ];

    /**
     * @var FixedUtcTime|null
     */
    private ?FixedUtcTime $fixed = null;

    /**
     * Set the time
     *
     * @param string $utc Moment in UTC as Y-m-d H:i:s
     * @return void
     */
    public function at(string $utc): void
    {
        $this->fixed?->restore();
        $this->fixed = FixedUtcTime::setTo($utc);
        Container::forget(self::HOLDERS);
    }

    /**
     * Put the application's own clock back
     *
     * @return void
     */
    public function restore(): void
    {
        $this->fixed?->restore();
        $this->fixed = null;
        Container::forget(self::HOLDERS);
    }
}
