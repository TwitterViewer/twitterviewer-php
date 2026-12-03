<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * A poll attached to a post.
 */
final class Poll
{
    /**
     * @param list<PollOption> $options
     */
    public function __construct(
        public readonly array $options,
        public readonly ?int $totalVotes,
        public readonly ?\DateTimeImmutable $endsAt,
        public readonly bool $ended,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            options: $r->objects('options', PollOption::fromReader(...)),
            totalVotes: $r->nullableInt('totalVotes'),
            endsAt: $r->nullableTime('endsAt'),
            ended: $r->bool('ended'),
        );
    }
}
