<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;

/**
 * Signing in with a code, or a one-click link, sent to the account's email address
 *
 * It proves who the customer is on its own, as a first step; it never answers a second step, so an account with a
 * second step still goes on to it.
 */
class EmailMethod implements SignInMethodInterface
{
    /**
     * The method's code, which the sign-in records as the first step's method
     */
    public const CODE = 'email';

    /**
     * @param EmailSignInConfigInterface $config
     */
    public function __construct(private readonly EmailSignInConfigInterface $config)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)__('Email code');
    }

    /**
     * @inheritDoc
     */
    public function getRoles(): array
    {
        return [SignInRole::SignIn];
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->config->isEnabled($websiteId);
    }
}
