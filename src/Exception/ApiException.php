<?php

declare(strict_types=1);

namespace TwitterViewer\Exception;

/**
 * The API answered with a non-2xx status.
 */
final class ApiException extends \RuntimeException implements TwitterViewerException
{
    /**
     * @param int                  $status        HTTP status.
     * @param string|null          $errorCode     One of the TwitterViewer\ErrorCode constants; null when the body is not
     *                                            an API error (for example a gateway error page).
     * @param int|null             $retryAfterSec Seconds to wait before trying again, when the server says so.
     * @param array<string, mixed> $details       Extra data, such as reason, required and balance on a 402.
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly ?string $errorCode = null,
        public readonly ?int $retryAfterSec = null,
        public readonly array $details = [],
    ) {
        parent::__construct($message, $status);
    }
}
