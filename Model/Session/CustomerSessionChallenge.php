<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model\Session;

use Hryvinskyi\CustomerSignInEmail\Model\ChallengeSessionInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;

/**
 * Keeps the awaited code and the opened sign-in link in the customer session
 *
 * The awaited code is the challenge id, or a decoy's entries left and its expiry as a Unix time, with the address it
 * was requested for. The link is its token: kept on the server, never in a page's address.
 */
class CustomerSessionChallenge implements ChallengeSessionInterface
{
    /**
     * The customer session key that holds the awaited code
     */
    public const CHALLENGE_KEY = 'hryvinskyi_customer_sign_in_email_challenge';

    /**
     * The customer session key that holds the opened sign-in link's token
     */
    public const LINK_KEY = 'hryvinskyi_customer_sign_in_email_link';

    /**
     * @param Session $session Read through, which starts the session and binds its storage
     * @param Storage $storage The customer session's data, written here: the session writes only through magic
     *     methods
     * @param \DateTimeImmutableFactory $dates
     */
    public function __construct(
        private readonly Session $session,
        private readonly Storage $storage,
        private readonly \DateTimeImmutableFactory $dates
    ) {
    }

    /**
     * @inheritDoc
     */
    public function keepChallenge(string $challengeId, string $address): void
    {
        $this->write(self::CHALLENGE_KEY, ['challenge_id' => $challengeId, 'address' => $address]);
    }

    /**
     * @inheritDoc
     */
    public function keepDecoy(int $entriesLeft, \DateTimeImmutable $expiresAt, string $address): void
    {
        $this->write(self::CHALLENGE_KEY, [
            'decoy_entries_left' => $entriesLeft,
            'decoy_expires_at' => $expiresAt->getTimestamp(),
            'address' => $address,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function awaitedAddress(): ?string
    {
        $address = $this->challenge()['address'] ?? null;

        return is_string($address) && $address !== '' ? $address : null;
    }

    /**
     * @inheritDoc
     */
    public function challengeId(): ?string
    {
        $id = $this->challenge()['challenge_id'] ?? null;

        return is_string($id) && $id !== '' ? $id : null;
    }

    /**
     * @inheritDoc
     */
    public function decoyEntriesLeft(): ?int
    {
        $left = $this->challenge()['decoy_entries_left'] ?? null;

        return is_int($left) ? $left : null;
    }

    /**
     * @inheritDoc
     */
    public function decoyExpiresAt(): ?\DateTimeImmutable
    {
        $at = $this->challenge()['decoy_expires_at'] ?? null;

        return is_int($at) ? $this->dates->create(['datetime' => '@' . $at]) : null;
    }

    /**
     * @inheritDoc
     */
    public function forgetChallenge(): void
    {
        $this->session->start();
        $this->storage->unsetData(self::CHALLENGE_KEY);
    }

    /**
     * @inheritDoc
     */
    public function keepLinkToken(string $token): void
    {
        $this->write(self::LINK_KEY, $token);
    }

    /**
     * @inheritDoc
     */
    public function linkToken(): ?string
    {
        $token = $this->session->getData(self::LINK_KEY);

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * @inheritDoc
     */
    public function forgetLinkToken(): void
    {
        $this->session->start();
        $this->storage->unsetData(self::LINK_KEY);
    }

    /**
     * Write a value of this module into the session
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    private function write(string $key, mixed $value): void
    {
        $this->session->start();
        $this->storage->setData($key, $value);
    }

    /**
     * The awaited code as the session holds it
     *
     * @return array<mixed>
     */
    private function challenge(): array
    {
        $challenge = $this->session->getData(self::CHALLENGE_KEY);

        return is_array($challenge) ? $challenge : [];
    }
}
