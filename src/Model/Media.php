<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * A photo, video or GIF attached to a post.
 */
final class Media
{
    /**
     * @param string $kind photo, video or gif.
     * @param string $url Photo address; cover image for video and GIF.
     * @param list<VideoVariant> $variants
     */
    public function __construct(
        public readonly string $id,
        public readonly string $kind,
        public readonly string $url,
        public readonly ?int $width,
        public readonly ?int $height,
        public readonly ?string $altText,
        public readonly ?float $durationMs,
        public readonly array $variants,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            id: $r->string('id'),
            kind: $r->string('kind'),
            url: $r->string('url'),
            width: $r->nullableInt('width'),
            height: $r->nullableInt('height'),
            altText: $r->nullableString('altText'),
            durationMs: $r->nullableFloat('durationMs'),
            variants: $r->objects('variants', VideoVariant::fromReader(...)),
        );
    }
}
