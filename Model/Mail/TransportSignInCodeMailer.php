<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model\Mail;

use Hryvinskyi\CustomerSignInEmail\Model\EmailSignInConfigInterface;
use Hryvinskyi\CustomerSignInEmail\Model\SignInCodeMailerInterface;
use Hryvinskyi\VerificationCode\Api\Data\IssuedCodeInterface;
use Magento\Customer\Api\CustomerNameGenerationInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Framework\UrlInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends the sign-in code as a transactional email of the store view the visitor asked from
 *
 * The message carries the code, a button to the sign-in link of the same challenge, and how long both work. A
 * message that cannot be sent is logged without the code or the link, and dropped.
 */
class TransportSignInCodeMailer implements SignInCodeMailerInterface
{
    /**
     * The route that takes a sign-in link
     */
    private const LINK_ROUTE = 'customersignin/email/link';

    /**
     * @param TransportBuilder $transportBuilder
     * @param StateInterface $inlineTranslation
     * @param CustomerNameGenerationInterface $customerNames
     * @param EmailSignInConfigInterface $config
     * @param UrlInterface $urls
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly TransportBuilder $transportBuilder,
        private readonly StateInterface $inlineTranslation,
        private readonly CustomerNameGenerationInterface $customerNames,
        private readonly EmailSignInConfigInterface $config,
        private readonly UrlInterface $urls,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function send(
        CustomerInterface $customer,
        IssuedCodeInterface $issued,
        int $lifetimeMinutes,
        int $storeId
    ): void {
        $name = $this->customerNames->getCustomerName($customer);
        $this->inlineTranslation->suspend();
        try {
            // The recipient is added last, right before the builder resets itself, so a message that fails while
            // it is built leaves no recipient behind for the next one.
            $this->transportBuilder
                ->setTemplateIdentifier($this->config->template($storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'customer_name' => $name,
                    'code' => $issued->getCode(),
                    'link_url' => $this->linkUrl((string)$issued->getLinkToken(), $storeId),
                    'lifetime_minutes' => (string)$lifetimeMinutes,
                ])
                ->setFromByScope($this->config->senderIdentity($storeId), $storeId)
                ->addTo((string)$customer->getEmail(), $name)
                ->getTransport()
                ->sendMessage();
        } catch (\Throwable $exception) {
            $this->logger->error('A sign-in code could not be sent by email.', ['exception' => $exception]);
        } finally {
            $this->inlineTranslation->resume();
        }
    }

    /**
     * The address of the sign-in link in a store view
     *
     * @param string $token
     * @param int $storeId
     * @return string
     */
    private function linkUrl(string $token, int $storeId): string
    {
        return $this->urls->getUrl(self::LINK_ROUTE, [
            '_scope' => $storeId,
            '_nosid' => true,
            '_query' => ['token' => $token],
        ]);
    }
}
