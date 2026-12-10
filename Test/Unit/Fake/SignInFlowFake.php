<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInEmail\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;

/**
 * Records every first step it is asked to finish and answers each with one outcome
 */
class SignInFlowFake implements SignInFlowInterface
{
    /**
     * @var list<string> Each finished first step, as `customerId:methodCode`
     */
    public array $completed = [];

    /**
     * @var SignInOutcomeInterface
     */
    public SignInOutcomeInterface $outcome;

    public function __construct()
    {
        $this->outcome = new class implements SignInOutcomeInterface {
            /**
             * @inheritDoc
             */
            public function getKind(): SignInOutcomeKind
            {
                return SignInOutcomeKind::SignedIn;
            }

            /**
             * @inheritDoc
             */
            public function getRefusalReason(): ?RefusalReason
            {
                return null;
            }

            /**
             * @inheritDoc
             */
            public function getAttemptsLeft(): ?int
            {
                return null;
            }
        };
    }

    /**
     * @inheritDoc
     */
    public function completeFirstStep(int $customerId, string $methodCode): SignInOutcomeInterface
    {
        $this->completed[] = $customerId . ':' . $methodCode;

        return $this->outcome;
    }

    /**
     * @inheritDoc
     */
    public function pending(): ?PendingSignInInterface
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function pendingEndedBy(): ?RefusalReason
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function cancelPending(): void
    {
    }
}
