<?php

declare(strict_types=1);

namespace TwitterViewer\Tests\Integration;

use PHPUnit\Framework\TestCase;
use TwitterViewer\Client;
use TwitterViewer\ErrorCode;
use TwitterViewer\Exception\ApiException;

/**
 * Runs only when TWITTERVIEWER_BASE_URL and TWITTERVIEWER_API_KEY are both set. Costs a few credits.
 */
final class LiveApiTest extends TestCase
{
    protected function setUp(): void
    {
        if (!getenv('TWITTERVIEWER_BASE_URL') || !getenv('TWITTERVIEWER_API_KEY')) {
            $this->markTestSkipped('Set TWITTERVIEWER_BASE_URL and TWITTERVIEWER_API_KEY to run integration tests');
        }
    }

    public function testCredits(): void
    {
        $this->assertGreaterThanOrEqual(0, (new Client())->credits()->total);
    }

    public function testConvert(): void
    {
        $client = new Client();

        $this->assertNotSame('', $client->convertToText('https://x.com/jack/status/20')->body);
        $this->assertNotEmpty($client->convert('https://x.com/jack/status/20')->posts);
    }

    public function testInvalidKey(): void
    {
        try {
            (new Client(apiKey: 'tv_live_' . str_repeat('0', 32)))->credits();
            $this->fail('Expected an ApiException');
        } catch (ApiException $e) {
            $this->assertSame(ErrorCode::UNAUTHORIZED, $e->errorCode);
        }
    }
}
