<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Controller\Email;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\CustomerSignInEmail\Model\CodeRequest;
use Hryvinskyi\CustomerSignInEmail\Model\CodeRequestNoticesInterface;
use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;

/**
 * Requests a sign-in code for the address of the sign-in form, `login[username]`
 *
 * The sign-in page's button and the page of its own both post here. A request that is not refused shows the same
 * message and the code page for any address. A request without an address goes to the page of its own, where the
 * address is typed; any other refusal goes back to the sign-in page.
 */
class Request implements HttpPostActionInterface
{
    private const CODE_PAGE = 'customersignin/email/code';
    private const SIGN_IN_PAGE = 'customer/account/login';
    private const START_PAGE = 'customersignin/email/start';

    /**
     * @param RequestInterface $request
     * @param ClientAddressInterface $clientAddress
     * @param EmailSignInInterface $signIn
     * @param CodeRequestNoticesInterface $notices
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ClientAddressInterface $clientAddress,
        private readonly EmailSignInInterface $signIn,
        private readonly CodeRequestNoticesInterface $notices,
        private readonly ManagerInterface $messages,
        private readonly RedirectFactory $redirects
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $login = $this->request->getParam('login');
        $address = is_array($login) && is_string($login['username'] ?? null) ? $login['username'] : '';
        $answer = $this->signIn->requestCode($address, $this->clientAddress->current());
        if ($answer === CodeRequest::Accepted) {
            $this->messages->addSuccessMessage((string)$this->notices->codeSent($address));
            return $this->redirects->create()->setPath(self::CODE_PAGE);
        }
        $this->messages->addErrorMessage((string)$this->notices->requestRefused($answer));

        return $this->redirects->create()->setPath(
            $answer === CodeRequest::NoAddress ? self::START_PAGE : self::SIGN_IN_PAGE
        );
    }
}
