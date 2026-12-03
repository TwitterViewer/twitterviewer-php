<?php

declare(strict_types=1);

namespace TwitterViewer;

use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use TwitterViewer\Exception\ApiException;
use TwitterViewer\Exception\InvalidArgumentException;
use TwitterViewer\Exception\NetworkException;
use TwitterViewer\Exception\UnexpectedResponseException;
use TwitterViewer\Model\ConvertResult;
use TwitterViewer\Model\CreditBalance;
use TwitterViewer\Model\Reader;
use TwitterViewer\Model\RepliesResult;

/**
 * Client of the TwitterViewer API (https://twitterviewer.ai/docs/api).
 *
 * The API needs a Plus plan: without it every call throws an ApiException with status 402, code LIMIT_REACHED and
 * details reason PLUS_REQUIRED.
 *
 * Every method throws a TwitterViewer\Exception\TwitterViewerException on failure.
 */
final class Client
{
    public const VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://twitterviewer.ai';
    public const DEFAULT_TIMEOUT = 90.0;
    public const DEFAULT_MAX_RETRIES = 2;

    /** A 429 or 5xx asking to wait longer than this is thrown instead of retried. */
    public const MAX_RETRY_AFTER_SEC = 120;

    private const BASE_BACKOFF_SEC = 0.5;
    private const MAX_BACKOFF_SEC = 8.0;

    private readonly string $apiKey;
    private readonly string $baseUrl;
    private readonly ClientInterface $httpClient;
    private readonly RequestFactoryInterface $requestFactory;
    private readonly StreamFactoryInterface $streamFactory;

    /** @var \Closure(float): void */
    private readonly \Closure $sleeper;

    /**
     * @param string|null          $apiKey     Defaults to the TWITTERVIEWER_API_KEY environment variable.
     * @param string|null          $baseUrl    Defaults to TWITTERVIEWER_BASE_URL, then https://twitterviewer.ai.
     * @param float|null           $timeout    Seconds per attempt, 90 by default. Only for the client this class creates
     *                                         (Guzzle or Symfony HttpClient); configure an injected client yourself.
     * @param int                  $maxRetries Retries after a 429, 5xx (except 501) or network error. 0 disables them.
     * @param ClientInterface|null $httpClient Any PSR-18 client; discovered when omitted.
     * @param (\Closure(float): void)|null $sleeper Waits between retries; receives seconds.
     */
    public function __construct(
        ?string $apiKey = null,
        ?string $baseUrl = null,
        ?float $timeout = null,
        private readonly int $maxRetries = self::DEFAULT_MAX_RETRIES,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
        ?\Closure $sleeper = null,
    ) {
        $apiKey = trim($apiKey ?? self::env('TWITTERVIEWER_API_KEY') ?? '');
        if ($apiKey === '') {
            throw new InvalidArgumentException('An API key is required: pass apiKey or set TWITTERVIEWER_API_KEY');
        }
        if ($timeout !== null && $timeout <= 0) {
            throw new InvalidArgumentException('timeout must be greater than 0');
        }
        if ($maxRetries < 0) {
            throw new InvalidArgumentException('maxRetries must be 0 or more');
        }
        if ($timeout !== null && $httpClient !== null) {
            throw new InvalidArgumentException('timeout cannot be applied to an injected HTTP client; configure it on that client');
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl ?? self::env('TWITTERVIEWER_BASE_URL') ?? self::DEFAULT_BASE_URL, '/');
        $this->httpClient = $httpClient ?? self::createHttpClient($timeout);
        $this->requestFactory = $requestFactory ?? Psr17FactoryDiscovery::findRequestFactory();
        $this->streamFactory = $streamFactory ?? Psr17FactoryDiscovery::findStreamFactory();
        $this->sleeper = $sleeper ?? static function (float $seconds): void {
            usleep((int) round($seconds * 1_000_000));
        };
    }

    /**
     * Converts a post, thread or profile (POST /api/v1/convert) and returns structured data.
     *
     * The format option only changes the markdown field (Format::Obsidian); use convertToPdf() for PDF.
     *
     * @param string $url A link to an X post or profile, or an @handle.
     */
    public function convert(string $url, ?ConvertOptions $options = null): ConvertResult
    {
        $request = $this->convertPost($url, self::jsonOptions($options), null, 'application/json');

        return ConvertResult::fromReader($this->sendJson($request));
    }

    /**
     * The same conversion through GET /api/v1/convert.
     */
    public function convertByQuery(string $url, ?ConvertOptions $options = null): ConvertResult
    {
        $query = ['url' => $url] + self::jsonOptions($options)->toParameters();
        $request = $this->request('GET', '/api/v1/convert', $query, 'application/json');

        return ConvertResult::fromReader($this->sendJson($request));
    }

    /**
     * Converts a link and returns only the document body: Markdown (default), Obsidian Markdown or plain text.
     */
    public function convertToText(string $url, ?ConvertOptions $options = null): Document
    {
        $format = $options->format ?? Format::Markdown;
        if ($format === Format::Json || $format === Format::Pdf) {
            throw new InvalidArgumentException('convertToText() accepts Markdown, Obsidian or Text; use convert() or convertToPdf()');
        }
        $request = $this->convertPost($url, $options ?? new ConvertOptions(), $format, 'text/markdown');

        return $this->sendDocument($request, $format);
    }

    /**
     * Converts a link to a PDF rendered by the server.
     */
    public function convertToPdf(string $url, ?ConvertOptions $options = null): Document
    {
        if ($options?->format !== null && $options->format !== Format::Pdf) {
            throw new InvalidArgumentException('convertToPdf() always returns a PDF; leave the format option empty');
        }
        $request = $this->convertPost($url, $options ?? new ConvertOptions(), Format::Pdf, 'application/pdf');

        return $this->sendDocument($request, Format::Pdf);
    }

    /**
     * Reads the replies under a post.
     *
     * @param string   $url A link to an X post.
     * @param int|null $max 1 to 100; 20 by default.
     */
    public function replies(string $url, ?int $max = null): RepliesResult
    {
        $request = $this->request('GET', '/api/v1/replies', ['url' => $url] + self::maxParameter($max), 'application/json');

        return RepliesResult::fromReader($this->sendJson($request));
    }

    /**
     * The credit balance. Costs no credits.
     */
    public function credits(): CreditBalance
    {
        return CreditBalance::fromReader($this->sendJson($this->request('GET', '/api/v1/credits', [], 'application/json')));
    }

    /**
     * Recent posts of a profile, addressed like on x.com. Returns Markdown unless the format option says otherwise.
     */
    public function swapProfile(string $handle, ?ConvertOptions $options = null): Document
    {
        return $this->swap('/api/v1/swap/' . self::handle($handle), $options);
    }

    /**
     * A post or thread, addressed like on x.com. Returns Markdown unless the format option says otherwise.
     */
    public function swapPost(string $handle, string $postId, ?ConvertOptions $options = null): Document
    {
        if (preg_match('/^\d{1,25}$/D', $postId) !== 1) {
            throw new InvalidArgumentException('postId must be the numeric id of a post');
        }

        return $this->swap('/api/v1/swap/' . self::handle($handle) . '/status/' . $postId, $options);
    }

    private function swap(string $path, ?ConvertOptions $options): Document
    {
        $format = $options->format ?? Format::Markdown;
        $request = $this->request('GET', $path, $options?->toParameters() ?? [], self::mediaType($format));

        return $this->sendDocument($request, $format);
    }

    private function convertPost(string $url, ConvertOptions $options, ?Format $format, string $accept): RequestInterface
    {
        $body = json_encode(['url' => $url] + $options->toParameters($format), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return $this->request('POST', '/api/v1/convert', [], $accept)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($this->streamFactory->createStream($body));
    }

    /**
     * @param array<string, string|int|bool> $query
     */
    private function request(string $method, string $path, array $query, string $accept): RequestInterface
    {
        $query = array_map(static fn (string|int|bool $v): string|int => is_bool($v) ? ($v ? 'true' : 'false') : $v, $query);
        $uri = $this->baseUrl . $path . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));

        return $this->requestFactory->createRequest($method, $uri)
            ->withHeader('Authorization', 'Bearer ' . $this->apiKey)
            ->withHeader('Accept', $accept)
            ->withHeader('User-Agent', 'twitterviewer-php/' . self::VERSION);
    }

    private function sendJson(RequestInterface $request): Reader
    {
        $data = json_decode((string) $this->send($request)->getBody(), true);
        if (!is_array($data)) {
            throw new UnexpectedResponseException('Expected a JSON object from the API; check the base URL');
        }

        return new Reader($data);
    }

    private function sendDocument(RequestInterface $request, Format $format): Document
    {
        $response = $this->send($request);
        $contentType = $response->getHeaderLine('content-type');
        if (!str_starts_with(strtolower($contentType), self::mediaType($format))) {
            throw new UnexpectedResponseException(sprintf(
                'Expected %s from the API, got "%s"; check the base URL',
                self::mediaType($format),
                $contentType,
            ));
        }
        return new Document(
            body: (string) $response->getBody(),
            contentType: $contentType,
            filename: self::filename($response->getHeaderLine('content-disposition')),
            creditsCharged: self::intHeader($response, 'x-credits-charged'),
            creditsRemaining: self::intHeader($response, 'x-credits-remaining'),
            rateLimitRemaining: self::intHeader($response, 'x-ratelimit-remaining'),
            postsReturned: self::intHeader($response, 'x-posts-returned'),
        );
    }

    /**
     * Sends the request, retrying 429, 5xx (except 501) and network errors, and returns a 2xx response. Repeating a
     * request is safe: the API returns the first result again without charging it twice.
     */
    private function send(RequestInterface $request): ResponseInterface
    {
        for ($attempt = 0;; $attempt++) {
            $canRetry = $attempt < $this->maxRetries;
            try {
                if ($request->getBody()->isSeekable()) {
                    $request->getBody()->rewind();
                }
                $response = $this->httpClient->sendRequest($request);
            } catch (ClientExceptionInterface $e) {
                // Not only NetworkExceptionInterface: Guzzle reports a connection reset or a truncated response as a
                // request exception.
                if ($canRetry) {
                    ($this->sleeper)(self::backoff($attempt));
                    continue;
                }
                throw new NetworkException('Could not reach the API: ' . $e->getMessage(), 0, $e);
            }

            $status = $response->getStatusCode();
            if ($status >= 200 && $status < 300) {
                return $response;
            }
            $error = self::apiException($response);
            // 501 means no data source can serve the request, so asking again does not help.
            $retryable = $status === 429 || ($status >= 500 && $status !== 501);
            if ($canRetry && $retryable && ($error->retryAfterSec ?? 0) <= self::MAX_RETRY_AFTER_SEC) {
                ($this->sleeper)($error->retryAfterSec !== null ? (float) $error->retryAfterSec : self::backoff($attempt));
                continue;
            }
            throw $error;
        }
    }

    private static function apiException(ResponseInterface $response): ApiException
    {
        $status = $response->getStatusCode();
        $data = json_decode((string) $response->getBody(), true);
        $error = is_array($data) && is_array($data['error'] ?? null) ? $data['error'] : [];
        $retryAfter = $error['retryAfterSec'] ?? self::intHeader($response, 'retry-after');
        $message = $error['message'] ?? null;
        $code = $error['code'] ?? null;
        $details = $error['details'] ?? null;

        return new ApiException(
            message: is_string($message) ? $message : sprintf('The API answered with HTTP %d', $status),
            status: $status,
            errorCode: is_string($code) ? $code : null,
            retryAfterSec: is_int($retryAfter) ? $retryAfter : null,
            details: is_array($details) ? $details : [],
        );
    }

    /**
     * Exponential backoff with jitter: about 0.5 s, 1 s, 2 s, up to 8 s.
     */
    private static function backoff(int $attempt): float
    {
        $delay = min(self::MAX_BACKOFF_SEC, self::BASE_BACKOFF_SEC * 2 ** $attempt);

        return $delay * (random_int(75, 100) / 100);
    }

    private static function createHttpClient(?float $timeout): ClientInterface
    {
        $seconds = $timeout ?? self::DEFAULT_TIMEOUT;
        // MAJOR_VERSION exists since Guzzle 7, the first release that implements PSR-18.
        if (defined('GuzzleHttp\\ClientInterface::MAJOR_VERSION')) {
            return new \GuzzleHttp\Client(['timeout' => $seconds, 'connect_timeout' => min(10.0, $seconds)]);
        }
        if (class_exists(\Symfony\Component\HttpClient\Psr18Client::class)) {
            return new \Symfony\Component\HttpClient\Psr18Client(
                \Symfony\Component\HttpClient\HttpClient::create(['timeout' => $seconds, 'max_duration' => $seconds]),
            );
        }
        if ($timeout !== null) {
            throw new InvalidArgumentException(
                'timeout needs Guzzle or Symfony HttpClient; otherwise pass a configured client as httpClient',
            );
        }

        return Psr18ClientDiscovery::find();
    }

    private static function env(string $name): ?string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function jsonOptions(?ConvertOptions $options): ConvertOptions
    {
        if ($options?->format === Format::Pdf) {
            throw new InvalidArgumentException('Use convertToPdf() to get a PDF');
        }

        return $options ?? new ConvertOptions();
    }

    /**
     * @return array<string, int>
     */
    private static function maxParameter(?int $max): array
    {
        return $max === null ? [] : ['max' => $max];
    }

    private static function handle(string $handle): string
    {
        $name = str_starts_with($handle, '@') ? substr($handle, 1) : $handle;
        if (preg_match('/^[A-Za-z0-9_]{1,15}$/D', $name) !== 1) {
            throw new InvalidArgumentException('handle must be an X username: 1 to 15 letters, digits or underscores');
        }

        return $name;
    }

    private static function mediaType(Format $format): string
    {
        return match ($format) {
            Format::Markdown, Format::Obsidian => 'text/markdown',
            Format::Text => 'text/plain',
            Format::Json => 'application/json',
            Format::Pdf => 'application/pdf',
        };
    }

    /**
     * Prefers the UTF-8 name (RFC 5987 filename*) over the ASCII fallback. Never returns a path.
     */
    private static function filename(string $disposition): ?string
    {
        $name = null;
        if (preg_match("/filename\*=UTF-8''([^;\s]+)/i", $disposition, $match) === 1) {
            $decoded = rawurldecode($match[1]);
            $name = preg_match('//u', $decoded) === 1 ? $decoded : null;
        }
        if ($name === null && preg_match('/filename="([^"]*)"/i', $disposition, $match) === 1) {
            $name = $match[1];
        }

        return $name === null ? null : str_replace(['/', '\\', "\0"], '-', $name);
    }

    private static function intHeader(ResponseInterface $response, string $name): ?int
    {
        $value = $response->getHeaderLine($name);

        return ctype_digit($value) ? (int) $value : null;
    }
}
