<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Controller\Email;

use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryResponderInterface;
use Hryvinskyi\CustomerSignInEmail\Model\LinkSignInInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Uses the sign-in link held in the session, when the visitor presses "Continue signing in"
 */
class LinkPost implements HttpPostActionInterface
{
    /**
     * @param LinkSignInInterface $entry
     * @param CodeEntryResponderInterface $responder
     */
    public function __construct(
        private readonly LinkSignInInterface $entry,
        private readonly CodeEntryResponderInterface $responder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        return $this->responder->respond($this->entry->followLink());
    }
}
