<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * Credits used by one call. 1 credit = 1 post returned.
 */
final class Billing
{
    /**
     * @param int $remaining Credits left; a very large fixed number for unlimited accounts.
     */
    public function __construct(
        public readonly int $charged,
        public readonly int $remaining,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            charged: $r->int('charged'),
            remaining: $r->int('remaining'),
        );
    }
}
