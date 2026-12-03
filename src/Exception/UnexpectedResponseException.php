<?php

declare(strict_types=1);

namespace TwitterViewer\Exception;

/**
 * A successful status came with a body this library cannot read, which usually means the base URL is wrong.
 */
final class UnexpectedResponseException extends \RuntimeException implements TwitterViewerException
{
}
