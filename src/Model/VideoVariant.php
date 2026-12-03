<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * One rendition of a video or GIF.
 */
final class VideoVariant
{
    /**
     * @param string $contentType video/mp4 or application/x-mpegURL.
     */
    public function __construct(
        public readonly string $url,
        public readonly string $contentType,
        public readonly ?float $bitrate,
        public readonly ?int $width,
        public readonly ?int $height,
    ) {
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            url: $r->string('url'),
            contentType: $r->string('contentType'),
            bitrate: $r->nullableFloat('bitrate'),
            width: $r->nullableInt('width'),
            height: $r->nullableInt('height'),
        );
    }
}
