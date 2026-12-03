<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInEmail\Model\SignInCodeMailerInterface;
use Hryvinskyi\VerificationCode\Api\Data\IssuedCodeInterface;
use Magento\Customer\Api\Data\CustomerInterface;

/**
 * Records every message it is asked to send
 */
class MailerFake implements SignInCodeMailerInterface
{
    /**
     * @var list<array{email: string, code: string, token: string|null, lifetime: int, store: int}>
     */
    public array $sent = [];

    /**
     * @inheritDoc
     */
    public function send(
        CustomerInterface $customer,
        IssuedCodeInterface $issued,
        int $lifetimeMinutes,
        int $storeId
    ): void {
        $this->sent[] = [
            'email' => (string)$customer->getEmail(),
            'code' => $issued->getCode(),
            'token' => $issued->getLinkToken(),
            'lifetime' => $lifetimeMinutes,
            'store' => $storeId,
        ];
    }
}
