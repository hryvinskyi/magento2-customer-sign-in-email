<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Model;

use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInConfig;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Settings that stay in range whatever is stored:
 * - a code always lives at least a minute: the code store refuses a shorter one, which would break every request;
 * - the wrong codes of an hour are always bounded.
 */
class EmailSignInConfigTest extends TestCase
{
    /**
     * @return array<string, array{mixed, int}>
     */
    public static function storedLifetimes(): array
    {
        return [
            'below a minute' => ['0', 1],
            'a whole number of minutes' => ['15', 15],
        ];
    }

    #[DataProvider('storedLifetimes')]
    public function testACodeLivesAtLeastAMinute(mixed $stored, int $minutes): void
    {
        $scopeConfig = self::createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn($stored);

        self::assertSame($minutes, (new EmailSignInConfig($scopeConfig))->codeLifetimeMinutes(1));
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function storedWrongCodeBudgets(): array
    {
        return [
            'below one' => ['0', 10],
            'one' => ['1', 1],
        ];
    }

    /**
     * A budget of no wrong codes would count nothing at all, so a stored value below one falls back to ten
     */
    #[DataProvider('storedWrongCodeBudgets')]
    public function testTheWrongCodesOfAnHourAreNeverUnbounded(mixed $stored, int $budget): void
    {
        $scopeConfig = self::createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn($stored);

        self::assertSame($budget, (new EmailSignInConfig($scopeConfig))->wrongCodesPerHour(1));
    }
}
