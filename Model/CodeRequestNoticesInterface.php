<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Magento\Framework\Phrase;

/**
 * The sentences a visitor is told when they request a sign-in code by email, each translated
 */
interface CodeRequestNoticesInterface
{
    /**
     * That a code was sent, said the same whether or not an account exists for the address
     *
     * @param string $address The address as the visitor typed it
     * @return Phrase
     */
    public function codeSent(string $address): Phrase;

    /**
     * Why a request for a code was refused
     *
     * @param CodeRequest $refusal Any answer but CodeRequest::Accepted
     * @return Phrase
     * @throws \LogicException For CodeRequest::Accepted, which is no refusal
     */
    public function requestRefused(CodeRequest $refusal): Phrase;
}
