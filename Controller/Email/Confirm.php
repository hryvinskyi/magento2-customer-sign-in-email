<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Controller\Email;

use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryNoticesInterface;
use Hryvinskyi\CustomerSignInEmail\Model\CodeEntryVerdict;
use Hryvinskyi\CustomerSignInEmail\Model\LinkSignInInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * The page with the "Continue signing in" button for the sign-in link held in the session
 *
 * The link is only checked here, never used; a link that no longer works sends the visitor to the sign-in page.
 */
class Confirm implements HttpGetActionInterface
{
    /**
     * @param LinkSignInInterface $entry
     * @param PageFactory $pages
     * @param RedirectFactory $redirects
     * @param ManagerInterface $messages
     * @param CodeEntryNoticesInterface $notices
     */
    public function __construct(
        private readonly LinkSignInInterface $entry,
        private readonly PageFactory $pages,
        private readonly RedirectFactory $redirects,
        private readonly ManagerInterface $messages,
        private readonly CodeEntryNoticesInterface $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        if ($this->entry->isLinkLive()) {
            return $this->pages->create();
        }
        $this->messages->addErrorMessage(
            (string)$this->notices->entryRefused(CodeEntryVerdict::LinkNoLongerWorks, 0)
        );

        return $this->redirects->create()->setPath('customer/account/login');
    }
}
