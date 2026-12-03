<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Model;

/**
 * What the visitor's session holds of an email sign-in: the code they wait for, and the link they opened
 *
 * A session waits for one code at a time. It is either a real challenge, issued for an account, or a decoy, kept for
 * an address without an account so that entering codes is answered as for a real one; keeping either replaces the
 * other. Either is kept with the address it was requested for, as it is counted.
 */
interface ChallengeSessionInterface
{
    /**
     * Wait for the code of a challenge issued for an account
     *
     * @param string $challengeId
     * @param string $address The address the code was requested for, lower-cased
     * @return void
     */
    public function keepChallenge(string $challengeId, string $address): void;

    /**
     * Wait for a code that was never issued, as for an account
     *
     * @param int $entriesLeft How many more entries it is answered as wrong
     * @param \DateTimeImmutable $expiresAt From when it is answered as no longer working
     * @param string $address The address the code was requested for, lower-cased
     * @return void
     */
    public function keepDecoy(int $entriesLeft, \DateTimeImmutable $expiresAt, string $address): void;

    /**
     * Get the address the awaited code, real or decoy, was requested for
     *
     * @return string|null Null when the session waits for no code
     */
    public function awaitedAddress(): ?string;

    /**
     * Get the challenge the session waits for
     *
     * @return string|null Null when it waits for none, or for a decoy
     */
    public function challengeId(): ?string;

    /**
     * Get how many more entries the decoy the session waits for is answered as wrong
     *
     * @return int|null Null when it waits for no decoy
     */
    public function decoyEntriesLeft(): ?int;

    /**
     * Get from when the decoy the session waits for is answered as no longer working
     *
     * @return \DateTimeImmutable|null Null when it waits for no decoy
     */
    public function decoyExpiresAt(): ?\DateTimeImmutable;

    /**
     * Stop waiting for a code
     *
     * @return void
     */
    public function forgetChallenge(): void;

    /**
     * Hold the token of a sign-in link the visitor opened, so that no page address carries it
     *
     * @param string $token
     * @return void
     */
    public function keepLinkToken(string $token): void;

    /**
     * Get the token of the sign-in link the visitor opened
     *
     * @return string|null
     */
    public function linkToken(): ?string;

    /**
     * Drop the held sign-in link token
     *
     * @return void
     */
    public function forgetLinkToken(): void;
}
