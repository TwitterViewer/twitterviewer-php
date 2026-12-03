<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * A long-form X article.
 */
final class Article
{
    /**
     * @param string $markdown Article body as Markdown; preview text when the body is not available.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $markdown,
        public readonly ?string $coverUrl,
        public readonly string $url,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            id: $r->string('id'),
            title: $r->string('title'),
            markdown: $r->string('markdown'),
            coverUrl: $r->nullableString('coverUrl'),
            url: $r->string('url'),
        );
    }
}
