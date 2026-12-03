<?php

declare(strict_types=1);

namespace TwitterViewer;

/**
 * Engagement numbers in the rendered document. JSON posts always carry their counts.
 */
enum Stats: string
{
    /** On every post (server default). */
    case All = 'all';

    /** On the first post only. */
    case Root = 'root';

    case Off = 'off';
}
