<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * The post a reply answers.
 */
final class ReplyTarget
{
    public function __construct(
        public readonly string $tweetId,
        public readonly string $handle,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            tweetId: $r->string('tweetId'),
            handle: $r->string('handle'),
        );
    }
}
