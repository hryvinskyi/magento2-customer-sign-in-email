<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Integration\Fixture;

use Magento\Framework\Mail\EmailMessage;
use Magento\TestFramework\Mail\Template\TransportBuilderMock;
use Symfony\Component\Mime\Part\TextPart;

/**
 * Every e-mail the test application sends through its shared test mail builder while a capture runs
 */
class SentMails
{
    /**
     * @var list<EmailMessage>
     */
    public array $messages = [];

    /**
     * @param TransportBuilderMock $builder
     */
    private function __construct(private readonly TransportBuilderMock $builder)
    {
    }

    /**
     * Start capturing, with nothing captured so far
     *
     * @return self
     */
    public static function capture(): self
    {
        $builder = Container::get(TransportBuilderMock::class);
        $builder->clean();
        $capture = new self($builder);
        $builder->setOnMessageSentCallback(static function (mixed $message) use ($capture): void {
            if ($message instanceof EmailMessage) {
                $capture->messages[] = $message;
            }
        });

        return $capture;
    }

    /**
     * Stop capturing
     *
     * @return void
     */
    public function stop(): void
    {
        $this->builder->clean();
    }

    /**
     * The decoded bodies of the captured messages sent to an address, in the order they were sent
     *
     * @param string $email
     * @return list<string>
     */
    public function bodiesTo(string $email): array
    {
        $bodies = [];
        foreach ($this->messages as $message) {
            foreach ($message->getTo() as $address) {
                if (strcasecmp((string)$address->getEmail(), $email) === 0) {
                    $body = $message->getSymfonyMessage()->getBody();
                    $bodies[] = $body instanceof TextPart ? $body->getBody() : $message->getBodyText();
                }
            }
        }

        return $bodies;
    }
}
