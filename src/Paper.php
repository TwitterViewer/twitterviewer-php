<?php

declare(strict_types=1);

namespace TwitterViewer;

/**
 * Page size of a PDF.
 */
enum Paper: string
{
    case A4 = 'a4';
    case Letter = 'letter';
}
