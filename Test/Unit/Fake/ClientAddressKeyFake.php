<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake;

use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;

/**
 * Keys every address of one network under the network's name: everything before the last dot
 */
class ClientAddressKeyFake implements ClientAddressKeyInterface
{
    /**
     * @inheritDoc
     */
    public function of(string $address): string
    {
        $dot = strrpos($address, '.');

        return $dot === false ? $address : substr($address, 0, $dot);
    }
}
