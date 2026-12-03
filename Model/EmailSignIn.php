<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Sends a sign-in code, with a one-click link to the same challenge, to the address a visitor types
 *
 * Whether an account exists for the address is never told: a request that is not refused is answered the same way
 * for any address. Only an account that can sign in on the current website gets a code; for any other address the
 * session waits for a decoy, which is answered as a real code would be and is never stored. A code is issued for the
 * account at its address, so it stops working when the address changes. An address whose wrong
 * codes of the hour are spent, account or not, gets no new code and nothing is counted. Requests are counted before
 * anything is looked up.
 */
class EmailSignIn
{
    /**
     * What the codes are issued for in the code store
     */
    public const PURPOSE = 'customer_sign_in_email';

    /**
     * How many entries a code allows
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * How many digits a code has
     */
    private const DIGITS = 6;

    /**
     * @param EmailSignInConfigInterface $config
     * @param StoreManagerInterface $stores
     * @param RequestThrottle $throttle
     * @param SignInAccounts $accounts
     * @param VerificationCodesInterface $codes
     * @param SignInCodeMailerInterface $mailer
     * @param ChallengeSessionInterface $session
     * @param UtcClockInterface $clock
     * @param WrongCodeBudget $wrongCodes
     * @param AddressBoundSubject $subjects
     */
    public function __construct(
        private readonly EmailSignInConfigInterface $config,
        private readonly StoreManagerInterface $stores,
        private readonly RequestThrottle $throttle,
        private readonly SignInAccounts $accounts,
        private readonly VerificationCodesInterface $codes,
        private readonly SignInCodeMailerInterface $mailer,
        private readonly ChallengeSessionInterface $session,
        private readonly UtcClockInterface $clock,
        private readonly WrongCodeBudget $wrongCodes,
        private readonly AddressBoundSubject $subjects
    ) {
    }

    /**
     * Send a sign-in code to the account of an address, when there is one, and wait for it in the session
     *
     * The address is trimmed and lower-cased, so it is looked up and counted the same however it was typed.
     *
     * @param string $address The address as the visitor typed it
     * @param string $clientAddress The network address of the client that asks
     * @return CodeRequest
     * @phpstan-impure
     */
    public function requestCode(string $address, string $clientAddress): CodeRequest
    {
        $store = $this->stores->getStore();
        $websiteId = (int)$store->getWebsiteId();
        if (!$this->config->isEnabled($websiteId)) {
            return CodeRequest::Unavailable;
        }
        $email = mb_strtolower(trim($address));
        if ($email === '') {
            return CodeRequest::NoAddress;
        }
        if ($this->wrongCodes->isSpent($email)) {
            return CodeRequest::TooManyWrongCodes;
        }
        if (!$this->throttle->allows($email, $clientAddress)) {
            return CodeRequest::Throttled;
        }

        $lifetimeMinutes = $this->config->codeLifetimeMinutes($websiteId);
        $customer = $this->accounts->find($email, $websiteId);
        if ($customer === null) {
            $this->session->keepDecoy(
                self::MAX_ATTEMPTS,
                $this->clock->now()->modify(sprintf('+%d minutes', $lifetimeMinutes)),
                $email
            );

            return CodeRequest::Accepted;
        }

        $issued = $this->codes->issue(
            self::PURPOSE,
            $this->subjects->of($customer),
            self::DIGITS,
            $lifetimeMinutes * 60,
            self::MAX_ATTEMPTS,
            true
        );
        $this->mailer->send($customer, $issued, $lifetimeMinutes, (int)$store->getId());
        $this->session->keepChallenge($issued->getChallengeId(), $email);

        return CodeRequest::Accepted;
    }
}
