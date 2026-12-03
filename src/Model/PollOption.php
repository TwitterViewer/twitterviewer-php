<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * One choice of a poll.
 */
final class PollOption
{
    public function __construct(
        public readonly string $label,
        public readonly ?int $votes,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            label: $r->string('label'),
            votes: $r->nullableInt('votes'),
        );
    }
}
