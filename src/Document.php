<?php

declare(strict_types=1);

namespace TwitterViewer;

use TwitterViewer\Exception\UnexpectedResponseException;
use TwitterViewer\Model\ConvertResult;
use TwitterViewer\Model\Reader;

/**
 * A raw response body (Markdown, plain text, PDF or JSON) with the metadata sent in the response headers.
 */
final class Document
{
    /**
     * @param string      $body               Text, or the binary PDF.
     * @param string|null $filename           Suggested file name in UTF-8, PDF only. Contains no path separators.
     * @param int|null    $rateLimitRemaining Requests left in this minute; null for accounts without a limit.
     * @param int|null    $postsReturned      Posts in the document, quoted posts included; Markdown and text only.
     */
    public function __construct(
        public readonly string $body,
        public readonly string $contentType,
        public readonly ?string $filename = null,
        public readonly ?int $creditsCharged = null,
        public readonly ?int $creditsRemaining = null,
        public readonly ?int $rateLimitRemaining = null,
        public readonly ?int $postsReturned = null,
    ) {
    }

    /**
     * Parses the body of a swap call made with Format::Json.
     *
     * @throws UnexpectedResponseException when the body is not a JSON conversion result.
     */
    public function toConvertResult(): ConvertResult
    {
        $data = json_decode($this->body, true);
        if (!is_array($data)) {
            throw new UnexpectedResponseException('The document is not JSON; request Format::Json to get a conversion result');
        }

        return ConvertResult::fromReader(new Reader($data));
    }
}
