<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * A converted post, thread, conversation or profile.
 */
final class ConvertResult
{
    /**
     * @param string $kind post, thread, conversation or profile.
     * @param UserLite $author A User instance when the full profile is available.
     * @param string $markdown The document as Markdown, or Obsidian Markdown when the format is obsidian.
     * @param string $text The same content as plain text.
     * @param list<Tweet> $posts
     * @param list<Tweet> $replies Filled only for the conversation scope.
     * @param int $postsReturned Posts, replies and quoted posts; the credit cost of a first request.
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly string $sourceUrl,
        public readonly UserLite $author,
        public readonly string $markdown,
        public readonly string $text,
        public readonly array $posts,
        public readonly array $replies,
        public readonly int $postsReturned,
        public readonly int $wordCount,
        public readonly Billing $credits,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            kind: $r->string('kind'),
            title: $r->string('title'),
            sourceUrl: $r->string('sourceUrl'),
            author: UserLite::fromReader($r->object('author')),
            markdown: $r->string('markdown'),
            text: $r->string('text'),
            posts: $r->objects('posts', Tweet::fromReader(...)),
            replies: $r->objects('replies', Tweet::fromReader(...)),
            postsReturned: $r->int('postsReturned'),
            wordCount: $r->int('wordCount'),
            credits: Billing::fromReader($r->object('credits')),
        );
    }
}
