<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the email sign-in settings of the `email` group of the sign-in methods configuration
 *
 * Both numbers are read by the suite's one rule for number settings, at least 1: a value that is not written with
 * digits alone or is below 1, a missing one included, gives the shipped 10. A code lives at least a minute, since the
 * code store refuses a shorter one, and a budget of no wrong codes would count nothing at all.
 */
class EmailSignInConfig implements EmailSignInConfigInterface
{
    private const ENABLED = 'customer_sign_in/email/enabled';
    private const CODE_LIFETIME = 'customer_sign_in/email/code_lifetime';
    private const DEFAULT_CODE_LIFETIME_MINUTES = 10;
    private const WRONG_CODES_PER_HOUR = 'customer_sign_in/email/failures_per_hour';
    private const DEFAULT_WRONG_CODES_PER_HOUR = 10;
    private const LEAST = 1;
    private const TEMPLATE = 'customer_sign_in/email/template';
    private const SENDER_IDENTITY = 'customer_sign_in/email/sender_identity';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param SettingNumberInterface $numbers
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly SettingNumberInterface $numbers
    ) {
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
        return $this->wholeNumber(self::CODE_LIFETIME, $websiteId, self::DEFAULT_CODE_LIFETIME_MINUTES);
    }

    /**
     * @inheritDoc
     */
    public function wrongCodesPerHour(int $websiteId): int
    {
        return $this->wholeNumber(self::WRONG_CODES_PER_HOUR, $websiteId, self::DEFAULT_WRONG_CODES_PER_HOUR);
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
     * A whole number of at least one, set for a website
     *
     * @param string $path
     * @param int $websiteId
     * @param int $default What a value that is no such number gives
     * @return int
     */
    private function wholeNumber(string $path, int $websiteId, int $default): int
    {
        return $this->numbers->wholeNumber(
            $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_WEBSITE, $websiteId),
            self::LEAST
        ) ?? $default;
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
