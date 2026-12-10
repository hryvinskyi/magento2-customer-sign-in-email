<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Controller\Email;

use Hryvinskyi\CustomerSignInEmail\Model\LinkSignInInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Takes the sign-in link of an email, `token`, and never signs anybody in
 *
 * Mail scanners open links, so opening one only moves its token into the session and goes on to the confirmation
 * page, whose address carries no token: page analytics report the full address of every page shown, and the token
 * signs a person in while it lives.
 */
class Link implements HttpGetActionInterface
{
    /**
     * @param RequestInterface $request
     * @param LinkSignInInterface $entry
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly LinkSignInInterface $entry,
        private readonly RedirectFactory $redirects
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $token = $this->request->getParam('token');
        $this->entry->holdLinkToken(is_string($token) ? $token : '');

        return $this->redirects->create()->setPath('customersignin/email/confirm');
    }
}
