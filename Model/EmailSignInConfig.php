<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the email sign-in settings of the `email` group of the sign-in methods configuration
 */
class EmailSignInConfig implements EmailSignInConfigInterface
{
    private const ENABLED = 'customer_sign_in/email/enabled';
    private const CODE_LIFETIME = 'customer_sign_in/email/code_lifetime';
    private const WRONG_CODES_PER_HOUR = 'customer_sign_in/email/failures_per_hour';
    private const DEFAULT_WRONG_CODES_PER_HOUR = 10;
    private const TEMPLATE = 'customer_sign_in/email/template';
    private const SENDER_IDENTITY = 'customer_sign_in/email/sender_identity';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->scopeConfig->isSetFlag(self::ENABLED, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * @inheritDoc
     */
    public function codeLifetimeMinutes(int $websiteId): int
    {
        $minutes = $this->scopeConfig->getValue(self::CODE_LIFETIME, ScopeInterface::SCOPE_WEBSITE, $websiteId);

        return max(1, is_numeric($minutes) ? (int)$minutes : 0);
    }

    /**
     * @inheritDoc
     *
     * A stored value below one, or no whole number, gives the default: a limit of none would count nothing at all.
     */
    public function wrongCodesPerHour(int $websiteId): int
    {
        $value = $this->scopeConfig->getValue(self::WRONG_CODES_PER_HOUR, ScopeInterface::SCOPE_WEBSITE, $websiteId);
        $number = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

        return is_int($number) && $number >= 1 ? $number : self::DEFAULT_WRONG_CODES_PER_HOUR;
    }

    /**
     * @inheritDoc
     */
    public function template(int $storeId): string
    {
        return $this->text(self::TEMPLATE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function senderIdentity(int $storeId): string
    {
        return $this->text(self::SENDER_IDENTITY, $storeId);
    }

    /**
     * A setting of a store view, as text
     *
     * @param string $path
     * @param int $storeId
     * @return string
     */
    private function text(string $path, int $storeId): string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_scalar($value) ? (string)$value : '';
    }
}
