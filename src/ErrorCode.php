<?php

declare(strict_types=1);

namespace TwitterViewer;

/**
 * Every error code the service defines. Compare against ApiException::$errorCode.
 */
final class ErrorCode
{
    public const INVALID_INPUT = 'INVALID_INPUT';
    public const UNAUTHORIZED = 'UNAUTHORIZED';
    public const FORBIDDEN = 'FORBIDDEN';
    public const NOT_FOUND = 'NOT_FOUND';
    public const PROTECTED = 'PROTECTED';
    public const SUSPENDED = 'SUSPENDED';
    public const CONFLICT = 'CONFLICT';
    public const LIMIT_REACHED = 'LIMIT_REACHED';
    public const RATE_LIMITED = 'RATE_LIMITED';
    public const UPSTREAM = 'UPSTREAM';
    public const UNSUPPORTED = 'UNSUPPORTED';
    public const INTERNAL = 'INTERNAL';
    public const TURNSTILE_FAILED = 'TURNSTILE_FAILED';
    public const HUMAN_CHECK_REQUIRED = 'HUMAN_CHECK_REQUIRED';
    public const INVALID_OR_EXPIRED_TOKEN = 'INVALID_OR_EXPIRED_TOKEN';
    public const EMAIL_SEND_FAILED = 'EMAIL_SEND_FAILED';
    public const EMAIL_NOT_CONFIGURED = 'EMAIL_NOT_CONFIGURED';
    public const EMAIL_BLOCKED = 'EMAIL_BLOCKED';
    public const SERVICE_UNAVAILABLE = 'SERVICE_UNAVAILABLE';

    private function __construct()
    {
    }
}
