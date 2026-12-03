<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\ViewModel;

use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInConfigInterface;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Whether email sign-in is offered on the current website, the addresses its pages post to and link to, and the
 * sign-in page's code request form
 *
 * Nothing here depends on the visitor, so the sign-in page that prints it stays cacheable. Tags in the widget's JSON
 * are hex-escaped, so a value cannot end the script element.
 */
class EmailSignIn implements ArgumentInterface
{
    /**
     * The id of the sign-in page's code request form, which its button names as its form
     */
    private const REQUEST_FORM_ID = 'customer-signin-email-request';

    /**
     * The widget that fills the request form's address as the form is submitted
     */
    private const REQUEST_COMPONENT = 'Hryvinskyi_CustomerSignInEmail/js/email-code-request';

    /**
     * The email field of the platform's sign-in form, whose address the request carries
     */
    private const ADDRESS_FIELD = '#email';

    /**
     * @param EmailSignInConfigInterface $config
     * @param StoreManagerInterface $stores
     * @param UrlInterface $urls
     * @param JsonHexTag $json
     */
    public function __construct(
        private readonly EmailSignInConfigInterface $config,
        private readonly StoreManagerInterface $stores,
        private readonly UrlInterface $urls,
        private readonly JsonHexTag $json
    ) {
    }

    /**
     * Whether email sign-in is switched on for the current website
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return $this->config->isEnabled((int)$this->stores->getStore()->getWebsiteId());
    }

    /**
     * Get the address a code request posts to
     *
     * @return string
     */
    public function getRequestUrl(): string
    {
        return $this->urls->getUrl('customersignin/email/request');
    }

    /**
     * Get the id of the sign-in page's code request form
     *
     * The form is printed outside the sign-in form; its button, among the sign-in form's other ways to sign in, names
     * it as its form.
     *
     * @return string
     */
    public function getRequestFormId(): string
    {
        return self::REQUEST_FORM_ID;
    }

    /**
     * Get the JSON that starts the request form's widget, which fills the form's address from the sign-in form
     *
     * @return string
     */
    public function getRequestFormInitJson(): string
    {
        return (string)$this->json->serialize([
            '#' . self::REQUEST_FORM_ID => [self::REQUEST_COMPONENT => ['addressSelector' => self::ADDRESS_FIELD]],
        ]);
    }

    /**
     * Get the address an entered code posts to
     *
     * @return string
     */
    public function getVerifyUrl(): string
    {
        return $this->urls->getUrl('customersignin/email/verify');
    }

    /**
     * Get the address the "Continue signing in" button posts to
     *
     * @return string
     */
    public function getLinkPostUrl(): string
    {
        return $this->urls->getUrl('customersignin/email/linkPost');
    }

    /**
     * Get the address of the sign-in page, where a new code is requested
     *
     * @return string
     */
    public function getSignInUrl(): string
    {
        return $this->urls->getUrl('customer/account/login');
    }
}
