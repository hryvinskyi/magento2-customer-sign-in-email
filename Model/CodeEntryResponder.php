<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\CustomerSignInEmail\Model\Data\CodeEntry;
use Hryvinskyi\CustomerSignInFrontend\Model\OutcomeResponderInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;

/**
 * Answers an entered code or a followed sign-in link
 *
 * A finished first step is answered as every sign-in step of the storefront is. A wrong code that allows more
 * entries goes back to the code page; anything else that did not work goes to the sign-in page, to request a new code.
 */
class CodeEntryResponder
{
    private const CODE_PAGE = 'customersignin/email/code';
    private const SIGN_IN_PAGE = 'customer/account/login';

    /**
     * @param OutcomeResponderInterface $outcomes
     * @param RedirectFactory $redirects
     * @param ManagerInterface $messages
     * @param EmailSignInNotices $notices
     */
    public function __construct(
        private readonly OutcomeResponderInterface $outcomes,
        private readonly RedirectFactory $redirects,
        private readonly ManagerInterface $messages,
        private readonly EmailSignInNotices $notices
    ) {
    }

    /**
     * Answer an entry with a redirect, and a message when it did not work
     *
     * @param CodeEntry $entry
     * @return ResultInterface
     */
    public function respond(CodeEntry $entry): ResultInterface
    {
        $outcome = $entry->getOutcome();
        if ($outcome !== null) {
            return $this->outcomes->respond($outcome);
        }
        $this->messages->addErrorMessage(
            (string)$this->notices->entryRefused($entry->getVerdict(), $entry->getAttemptsLeft())
        );

        return $this->redirects->create()->setPath(
            $entry->getVerdict() === CodeEntryVerdict::WrongCode ? self::CODE_PAGE : self::SIGN_IN_PAGE
        );
    }
}
