<?php

declare(strict_types=1);

namespace TwitterViewer\Tests;

use Http\Mock\Client as MockHttpClient;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use TwitterViewer\Client;

abstract class ClientTestCase extends TestCase
{
    protected const KEY = 'tv_live_00000000000000000000000000000000';

    protected MockHttpClient $http;

    /** @var list<float> */
    protected array $sleeps = [];

    protected function setUp(): void
    {
        $this->http = new MockHttpClient();
        $this->sleeps = [];
    }

    protected function client(int $maxRetries = Client::DEFAULT_MAX_RETRIES): Client
    {
        return new Client(
            apiKey: self::KEY,
            baseUrl: 'https://api.test/',
            maxRetries: $maxRetries,
            httpClient: $this->http,
            sleeper: function (float $seconds): void {
                $this->sleeps[] = $seconds;
            },
        );
    }

    /** @param array<string, mixed> $body */
    protected function queueJson(array $body, int $status = 200): void
    {
        $this->http->addResponse(new Response($status, ['content-type' => 'application/json'], (string) json_encode($body)));
    }

    /** @param array<string, string> $headers */
    protected function queueBody(string $body, string $contentType, array $headers = []): void
    {
        $this->http->addResponse(new Response(200, ['content-type' => $contentType] + $headers, $body));
    }

    /** @param array<string, mixed> $details */
    protected function queueError(int $status, string $code, ?int $retryAfterSec = null, array $details = []): void
    {
        $error = ['code' => $code, 'message' => 'Nope'];
        if ($retryAfterSec !== null) {
            $error['retryAfterSec'] = $retryAfterSec;
        }
        if ($details !== []) {
            $error['details'] = $details;
        }
        $this->queueJson(['error' => $error], $status);
    }

    protected function lastRequest(): RequestInterface
    {
        $requests = $this->http->getRequests();
        $this->assertNotEmpty($requests);

        return $requests[array_key_last($requests)];
    }

    /** @return array<array-key, mixed> */
    protected function query(RequestInterface $request): array
    {
        parse_str($request->getUri()->getQuery(), $query);

        return $query;
    }
}
