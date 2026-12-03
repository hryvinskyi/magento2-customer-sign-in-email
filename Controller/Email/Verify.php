<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Controller\Email;

use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryResponder;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInEntry;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Takes the code the visitor entered, `code`
 */
class Verify implements HttpPostActionInterface
{
    /**
     * @param RequestInterface $request
     * @param EmailSignInEntry $entry
     * @param CodeEntryResponder $responder
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly EmailSignInEntry $entry,
        private readonly CodeEntryResponder $responder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $code = $this->request->getParam('code');

        return $this->responder->respond($this->entry->enterCode(is_string($code) ? $code : ''));
    }
}
