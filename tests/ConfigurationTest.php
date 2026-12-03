<?php

declare(strict_types=1);

namespace TwitterViewer\Tests;

use TwitterViewer\Client;
use TwitterViewer\Exception\InvalidArgumentException;
use TwitterViewer\Exception\NetworkException;

final class ConfigurationTest extends ClientTestCase
{
    /** @var array<string, array{string|false, mixed, mixed}> */
    private array $saved = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['TWITTERVIEWER_API_KEY', 'TWITTERVIEWER_BASE_URL'] as $name) {
            $this->saved[$name] = [getenv($name), $_ENV[$name] ?? null, $_SERVER[$name] ?? null];
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $name => [$value, $env, $server]) {
            putenv($value === false ? $name : "$name=$value");
            if ($env !== null) {
                $_ENV[$name] = $env;
            }
            if ($server !== null) {
                $_SERVER[$name] = $server;
            }
        }
    }

    public function testReadsTheEnvironment(): void
    {
        putenv('TWITTERVIEWER_API_KEY=tv_live_env');
        putenv('TWITTERVIEWER_BASE_URL=http://localhost:3400');
        $this->queueJson(Fixtures::creditBalance());

        (new Client(httpClient: $this->http))->credits();

        $this->assertSame('http://localhost:3400/api/v1/credits', (string) $this->lastRequest()->getUri());
        $this->assertSame('Bearer tv_live_env', $this->lastRequest()->getHeaderLine('Authorization'));
    }

    public function testDefaultBaseUrl(): void
    {
        $this->queueJson(Fixtures::creditBalance());

        (new Client(apiKey: self::KEY, httpClient: $this->http))->credits();

        $this->assertSame('https://twitterviewer.ai/api/v1/credits', (string) $this->lastRequest()->getUri());
        $this->assertSame(90.0, Client::DEFAULT_TIMEOUT);
    }

    public function testRequiresAnApiKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Client(httpClient: $this->http);
    }

    public function testTimeoutCannotBeCombinedWithAnInjectedClient(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Client(apiKey: self::KEY, timeout: 5.0, httpClient: $this->http);
    }

    public function testRejectsNegativeRetries(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Client(apiKey: self::KEY, maxRetries: -1);
    }

    public function testDefaultClientReportsUnreachableHosts(): void
    {
        $client = new Client(apiKey: self::KEY, baseUrl: 'http://127.0.0.1:1', timeout: 2.0, maxRetries: 0);

        $this->expectException(NetworkException::class);
        $client->credits();
    }
}
