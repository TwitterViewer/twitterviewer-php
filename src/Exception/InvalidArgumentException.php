<?php

declare(strict_types=1);

namespace TwitterViewer\Exception;

/**
 * The client was configured or called with a value that can never work. Nothing was sent.
 */
final class InvalidArgumentException extends \InvalidArgumentException implements TwitterViewerException
{
}
