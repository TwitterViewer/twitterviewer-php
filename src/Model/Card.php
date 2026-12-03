<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * A link preview card.
 */
final class Card
{
    public function __construct(
        public readonly string $url,
        public readonly ?string $title,
        public readonly ?string $description,
        public readonly ?string $domain,
        public readonly ?string $imageUrl,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            url: $r->string('url'),
            title: $r->nullableString('title'),
            description: $r->nullableString('description'),
            domain: $r->nullableString('domain'),
            imageUrl: $r->nullableString('imageUrl'),
        );
    }
}
