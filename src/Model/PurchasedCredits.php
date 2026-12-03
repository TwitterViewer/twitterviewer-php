<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * Credits that never expire, including the sign-up credits.
 */
final class PurchasedCredits
{
    public function __construct(
        public readonly int $remaining,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            remaining: $r->int('remaining'),
        );
    }
}
