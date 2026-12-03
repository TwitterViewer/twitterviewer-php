<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * Credit balance by source.
 */
final class CreditBalance
{
    public function __construct(
        public readonly int $total,
        public readonly bool $unlimited,
        public readonly PlanCredits $plan,
        public readonly PurchasedCredits $purchased,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            total: $r->int('total'),
            unlimited: $r->bool('unlimited'),
            plan: PlanCredits::fromReader($r->object('plan')),
            purchased: PurchasedCredits::fromReader($r->object('purchased')),
        );
    }
}
