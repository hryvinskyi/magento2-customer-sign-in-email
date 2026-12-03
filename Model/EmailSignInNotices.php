<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Magento\Framework\Escaper;
use Magento\Framework\Phrase;

/**
 * The sentences the email sign-in pages tell a visitor, each translated
 */
class EmailSignInNotices
{
    /**
     * @param Escaper $escaper
     */
    public function __construct(private readonly Escaper $escaper)
    {
    }

    /**
     * That a code was sent, said the same whether or not an account exists for the address
     *
     * The address is the visitor's own input, so it is escaped before it joins the sentence.
     *
     * @param string $address
     * @return Phrase
     */
    public function codeSent(string $address): Phrase
    {
        return __(
            'If an account exists for %1, we sent a sign-in code to it.',
            $this->escaper->escapeHtml(mb_strtolower(trim($address)))
        );
    }

    /**
     * Why a request for a code was refused
     *
     * Each refusal of the closed set has a sentence of its own; an accepted request is told with codeSent().
     *
     * @param CodeRequest $refusal
     * @return Phrase
     */
    public function requestRefused(CodeRequest $refusal): Phrase
    {
        return match ($refusal) {
            CodeRequest::Unavailable => __('Email sign-in is not available.'),
            CodeRequest::Throttled => __('Too many sign-in codes were requested. Wait a few minutes and try again.'),
            CodeRequest::NoAddress => __('Enter your email address.'),
            CodeRequest::TooManyWrongCodes => $this->tooManyWrongCodes(),
            CodeRequest::Accepted => throw new \LogicException('An accepted request for a code is no refusal.'),
        };
    }

    /**
     * Why an entered code or a followed link did not finish the first step
     *
     * Each refusal of the closed set has a sentence of its own; a completed entry is answered by the sign-in.
     *
     * @param CodeEntryVerdict $verdict
     * @param int $attemptsLeft
     * @return Phrase
     */
    public function entryRefused(CodeEntryVerdict $verdict, int $attemptsLeft): Phrase
    {
        return match ($verdict) {
            CodeEntryVerdict::WrongCode => __('That code is not right. You have %1 attempts left.', $attemptsLeft),
            CodeEntryVerdict::NoAttemptsLeft => __(
                'That code is not right, and no attempts are left. Request a new code.'
            ),
            CodeEntryVerdict::CodeNoLongerWorks => __('This code no longer works. Request a new code.'),
            CodeEntryVerdict::LinkNoLongerWorks => __('This link no longer works. Request a new code.'),
            CodeEntryVerdict::TooManyWrongCodes => $this->tooManyWrongCodes(),
            CodeEntryVerdict::Completed => throw new \LogicException('A completed entry is no refusal.'),
        };
    }

    /**
     * That the address has no wrong codes left within the hour, said alike to an entry and to a request
     *
     * @return Phrase
     */
    private function tooManyWrongCodes(): Phrase
    {
        return __('Too many wrong codes. Wait an hour and request a new code.');
    }
}
