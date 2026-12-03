<?php

declare(strict_types=1);

namespace TwitterViewer;

/**
 * Output format of a conversion.
 */
enum Format: string
{
    case Markdown = 'markdown';

    /** Markdown with YAML front matter for Obsidian. */
    case Obsidian = 'obsidian';

    case Text = 'text';

    case Json = 'json';

    /** Server-side PDF. */
    case Pdf = 'pdf';
}
