<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * Replies under a post.
 */
final class RepliesResult
{
    /**
     * @param list<Tweet> $replies
     * @param int $postsReturned Number of replies. Quoted posts are not counted here but are charged.
     */
    public function __construct(
        public readonly string $sourceUrl,
        public readonly array $replies,
        public readonly int $postsReturned,
        public readonly Billing $credits,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            sourceUrl: $r->string('sourceUrl'),
            replies: $r->objects('replies', Tweet::fromReader(...)),
            postsReturned: $r->int('postsReturned'),
            credits: Billing::fromReader($r->object('credits')),
        );
    }
}
