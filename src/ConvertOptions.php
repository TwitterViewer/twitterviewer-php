<?php

declare(strict_types=1);

namespace TwitterViewer;

/**
 * Optional settings of the convert and swap operations. Anything left null is not sent, so the server default applies.
 */
final class ConvertOptions
{
    /**
     * @param Scope|null  $scope   Post links only. Server default: thread.
     * @param Format|null $format  Output format. Each client method documents which values it accepts.
     * @param Stats|null  $stats   Engagement numbers in the rendered document. Server default: all.
     * @param int|null    $max     Profile links only: number of recent posts, 1 to 200. Server default: 20.
     * @param bool|null   $replies Profile links only: include the account's replies. Server default: false.
     * @param bool|null   $reposts Profile links only: include reposts. Server default: false.
     * @param Paper|null  $paper   PDF page size. Server default: a4.
     */
    public function __construct(
        public readonly ?Scope $scope = null,
        public readonly ?Format $format = null,
        public readonly ?Stats $stats = null,
        public readonly ?int $max = null,
        public readonly ?bool $replies = null,
        public readonly ?bool $reposts = null,
        public readonly ?Paper $paper = null,
    ) {
    }

    /**
     * The options that are set, keyed by API parameter name.
     *
     * @internal
     *
     * @return array<string, string|int|bool>
     */
    public function toParameters(?Format $format = null): array
    {
        return array_filter([
            'scope' => $this->scope?->value,
            'format' => ($format ?? $this->format)?->value,
            'stats' => $this->stats?->value,
            'max' => $this->max,
            'replies' => $this->replies,
            'reposts' => $this->reposts,
            'paper' => $this->paper?->value,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
