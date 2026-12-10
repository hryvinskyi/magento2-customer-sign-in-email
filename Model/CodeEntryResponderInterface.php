<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\CustomerSignInEmail\Model\Data\CodeEntry;
use Magento\Framework\Controller\ResultInterface;

/**
 * Answers an entered code or a followed sign-in link
 */
interface CodeEntryResponderInterface
{
    /**
     * Answer an entry with a redirect, and a message when it did not work
     *
     * @param CodeEntry $entry
     * @return ResultInterface
     */
    public function respond(CodeEntry $entry): ResultInterface;
}
