<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * A post on X.
 */
final class Tweet
{
    /**
     * @param list<Media> $media
     */
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        public readonly UserLite $author,
        public readonly string $text,
        public readonly ?string $lang,
        public readonly \DateTimeImmutable $createdAt,
        public readonly ?int $replyCount,
        public readonly ?int $repostCount,
        public readonly ?int $likeCount,
        public readonly ?int $quoteCount,
        public readonly ?int $bookmarkCount,
        public readonly ?int $viewCount,
        public readonly array $media,
        public readonly ?Tweet $quoted,
        public readonly ?UserLite $repostedBy,
        public readonly ?ReplyTarget $inReplyTo,
        public readonly ?string $conversationId,
        public readonly bool $pinned,
        public readonly ?Article $article,
        public readonly ?Poll $poll,
        public readonly ?Card $card,
        public readonly ?string $communityNote,
        public readonly bool $sensitive,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            id: $r->string('id'),
            url: $r->string('url'),
            author: UserLite::fromReader($r->object('author')),
            text: $r->string('text'),
            lang: $r->nullableString('lang'),
            createdAt: $r->time('createdAt'),
            replyCount: $r->nullableInt('replyCount'),
            repostCount: $r->nullableInt('repostCount'),
            likeCount: $r->nullableInt('likeCount'),
            quoteCount: $r->nullableInt('quoteCount'),
            bookmarkCount: $r->nullableInt('bookmarkCount'),
            viewCount: $r->nullableInt('viewCount'),
            media: $r->objects('media', Media::fromReader(...)),
            quoted: ($o = $r->nullableObject('quoted')) ? Tweet::fromReader($o) : null,
            repostedBy: ($o = $r->nullableObject('repostedBy')) ? UserLite::fromReader($o) : null,
            inReplyTo: ($o = $r->nullableObject('inReplyTo')) ? ReplyTarget::fromReader($o) : null,
            conversationId: $r->nullableString('conversationId'),
            pinned: $r->bool('pinned'),
            article: ($o = $r->nullableObject('article')) ? Article::fromReader($o) : null,
            poll: ($o = $r->nullableObject('poll')) ? Poll::fromReader($o) : null,
            card: ($o = $r->nullableObject('card')) ? Card::fromReader($o) : null,
            communityNote: $r->nullableString('communityNote'),
            sensitive: $r->nullableBool('sensitive') ?? false,
        );
    }
}
