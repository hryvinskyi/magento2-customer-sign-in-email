<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\SettingNumber;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInConfig;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Both numbers are read by the suite's rule for number settings, at least one, with a shipped default of ten for a
 * value below one or mistyped:
 * - a code always lives at least a minute: the code store refuses a shorter one, which would break every request;
 * - the wrong codes of an hour are always bounded: a budget of none would count nothing at all.
 */
class EmailSignInConfigTest extends TestCase
{
    /**
     * @return array<string, array{mixed, int}>
     */
    public static function storedLifetimes(): array
    {
        return [
            'a minute, the least value, is kept' => ['1', 1],
            'below a minute gives ten minutes' => ['0', 10],
            'a mistyped lifetime gives ten minutes' => [' 15 ', 10],
        ];
    }

    #[DataProvider('storedLifetimes')]
    public function testACodeLivesAtLeastAMinute(mixed $stored, int $minutes): void
    {
        $scopeConfig = self::createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn($stored);

        self::assertSame(
            $minutes,
            (new EmailSignInConfig($scopeConfig, new SettingNumber()))->codeLifetimeMinutes(1)
        );
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function storedWrongCodeBudgets(): array
    {
        return [
            'one, the least value, is kept' => ['1', 1],
            'below one gives ten' => ['0', 10],
            'a mistyped budget gives ten' => ['+15', 10],
        ];
    }

    #[DataProvider('storedWrongCodeBudgets')]
    public function testTheWrongCodesOfAnHourAreNeverUnbounded(mixed $stored, int $budget): void
    {
        $scopeConfig = self::createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn($stored);

        self::assertSame(
            $budget,
            (new EmailSignInConfig($scopeConfig, new SettingNumber()))->wrongCodesPerHour(1)
        );
    }
}
