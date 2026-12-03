<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Controller\Email;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * A page of its own that asks for the address a sign-in code goes to
 *
 * A request for a code sent without an address leads here. The page needs no script: the sign-in page shows its
 * "Email me a sign-in code" button only once its script has run, and this page stays open to a visitor without one.
 */
class Start implements HttpGetActionInterface
{
    /**
     * @param PageFactory $pages
     */
    public function __construct(private readonly PageFactory $pages)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        return $this->pages->create();
    }
}
