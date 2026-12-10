<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Controller\Email;

use Hryvinskyi\CustomerSignInEmail\Model\CodeSignInInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * The page that asks for the emailed code; without a requested code, the sign-in page
 */
class Code implements HttpGetActionInterface
{
    /**
     * @param CodeSignInInterface $entry
     * @param PageFactory $pages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly CodeSignInInterface $entry,
        private readonly PageFactory $pages,
        private readonly RedirectFactory $redirects
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        if (!$this->entry->hasChallenge()) {
            return $this->redirects->create()->setPath('customer/account/login');
        }

        return $this->pages->create();
    }
}
