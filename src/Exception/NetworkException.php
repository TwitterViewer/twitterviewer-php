<?php

declare(strict_types=1);

namespace TwitterViewer\Exception;

/**
 * No response was received: DNS, connection, TLS or timeout failure. The PSR-18 exception is available as getPrevious().
 */
final class NetworkException extends \RuntimeException implements TwitterViewerException
{
}
