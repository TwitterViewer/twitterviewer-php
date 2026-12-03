<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * This month's subscription credits.
 */
final class PlanCredits
{
    /**
     * @param \DateTimeImmutable|null $expiresAt When these credits reset.
     */
    public function __construct(
        public readonly int $remaining,
        public readonly int $granted,
        public readonly ?\DateTimeImmutable $expiresAt,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            remaining: $r->int('remaining'),
            granted: $r->int('granted'),
            expiresAt: $r->nullableTime('expiresAt'),
        );
    }
}
