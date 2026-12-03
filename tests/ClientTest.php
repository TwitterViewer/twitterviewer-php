<?php

declare(strict_types=1);

namespace TwitterViewer\Tests;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Nyholm\Psr7\Request;
use Nyholm\Psr7\Response;
use TwitterViewer\Client;
use TwitterViewer\ConvertOptions;
use TwitterViewer\ErrorCode;
use TwitterViewer\Exception\ApiException;
use TwitterViewer\Exception\InvalidArgumentException;
use TwitterViewer\Exception\NetworkException;
use TwitterViewer\Exception\UnexpectedResponseException;
use TwitterViewer\Format;
use TwitterViewer\Model\User;
use TwitterViewer\Paper;
use TwitterViewer\Scope;
use TwitterViewer\Stats;

final class ClientTest extends ClientTestCase
{
    public function testConvertPostsJsonAndParsesTheResult(): void
    {
        $this->queueJson(Fixtures::convertResult());

        $result = $this->client()->convert('https://x.com/NASA/status/20', new ConvertOptions(
            scope: Scope::Conversation,
            format: Format::Obsidian,
            stats: Stats::Root,
            max: 50,
            replies: true,
            reposts: false,
        ));

        $request = $this->lastRequest();
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.test/api/v1/convert', (string) $request->getUri());
        $this->assertSame('Bearer ' . self::KEY, $request->getHeaderLine('Authorization'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
        $this->assertSame('twitterviewer-php/' . Client::VERSION, $request->getHeaderLine('User-Agent'));
        $this->assertSame([
            'url' => 'https://x.com/NASA/status/20', 'scope' => 'conversation', 'format' => 'obsidian',
            'stats' => 'root', 'max' => 50, 'replies' => true, 'reposts' => false,
        ], json_decode((string) $request->getBody(), true));

        $this->assertSame('thread', $result->kind);
        $this->assertSame(2, $result->credits->charged);
        $this->assertInstanceOf(User::class, $result->author);
        $this->assertSame(90000000, $result->author->followers);
        $tweet = $result->posts[0];
        $this->assertSame('2026-11-30', $tweet->createdAt->format('Y-m-d'));
        $this->assertSame('20', $tweet->quoted?->id);
        $this->assertSame(1500.0, $tweet->media[0]->durationMs);
        $this->assertSame(832000.0, $tweet->media[0]->variants[0]->bitrate);
        $this->assertSame('Yes', $tweet->poll?->options[0]->label);
        $this->assertSame('19', $tweet->inReplyTo?->tweetId);
        $this->assertSame('# T', $tweet->article?->markdown);
        $this->assertSame('example.com', $tweet->card?->domain);
        $this->assertFalse($tweet->sensitive);
    }

    public function testConvertWithoutOptionsSendsOnlyTheUrl(): void
    {
        $this->queueJson(['author' => Fixtures::userLite()] + Fixtures::convertResult());

        $result = $this->client()->convert('@NASA');

        $this->assertSame(['url' => '@NASA'], json_decode((string) $this->lastRequest()->getBody(), true));
        $this->assertNotInstanceOf(User::class, $result->author);
    }

    public function testConvertByQueryUsesGet(): void
    {
        $this->queueJson(Fixtures::convertResult());

        $this->client()->convertByQuery('https://x.com/NASA', new ConvertOptions(max: 5, replies: false, reposts: true));

        $request = $this->lastRequest();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('/api/v1/convert', $request->getUri()->getPath());
        $this->assertSame(
            ['url' => 'https://x.com/NASA', 'max' => '5', 'replies' => 'false', 'reposts' => 'true'],
            $this->query($request),
        );
    }

    public function testConvertToTextReturnsTheBodyAndHeaders(): void
    {
        $this->queueBody('# Hello', 'text/markdown; charset=utf-8', [
            'x-credits-charged' => '1', 'x-credits-remaining' => '49', 'x-ratelimit-remaining' => '9', 'x-posts-returned' => '1',
        ]);

        $document = $this->client()->convertToText('https://x.com/NASA/status/20');

        $this->assertSame('# Hello', $document->body);
        $this->assertSame(1, $document->creditsCharged);
        $this->assertSame(49, $document->creditsRemaining);
        $this->assertSame(9, $document->rateLimitRemaining);
        $this->assertSame(1, $document->postsReturned);
        $this->assertNull($document->filename);
        $this->assertSame('text/markdown', $this->lastRequest()->getHeaderLine('Accept'));
        $this->assertSame('markdown', json_decode((string) $this->lastRequest()->getBody(), true)['format']);
    }

    public function testConvertToPlainText(): void
    {
        $this->queueBody('Hello', 'text/plain; charset=utf-8');

        $document = $this->client()->convertToText('@NASA', new ConvertOptions(format: Format::Text));

        $this->assertSame('Hello', $document->body);
        $this->assertNull($document->rateLimitRemaining);
    }

    public function testConvertToPdfReturnsBinary(): void
    {
        $pdf = "%PDF-1.7\n\x00\x01\xff\xfe";
        $this->queueBody($pdf, 'application/pdf', ['content-disposition' => 'inline; filename="Hello.pdf"', 'x-credits-charged' => '2']);

        $document = $this->client()->convertToPdf('https://x.com/NASA/status/20', new ConvertOptions(paper: Paper::Letter));

        $this->assertSame($pdf, $document->body);
        $this->assertSame('Hello.pdf', $document->filename);
        $this->assertSame(2, $document->creditsCharged);
        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('pdf', $body['format']);
        $this->assertSame('letter', $body['paper']);
        $this->assertSame('application/pdf', $this->lastRequest()->getHeaderLine('Accept'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function dispositions(): iterable
    {
        yield 'utf-8 name wins' => [
            'inline; filename="thread.pdf"; filename*=UTF-8\'\'%E5%AE%87%E5%AE%99-1.pdf', "\u{5B87}\u{5B99}-1.pdf",
        ];
        yield 'no path separators' => ['inline; filename*=UTF-8\'\'..%2F..%2Fetc.pdf', '..-..-etc.pdf'];
        yield 'invalid utf-8 falls back' => ['inline; filename="a.pdf"; filename*=UTF-8\'\'%FF.pdf', 'a.pdf'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dispositions')]
    public function testPdfFilename(string $header, string $expected): void
    {
        $this->queueBody('%PDF', 'application/pdf', ['content-disposition' => $header]);

        $this->assertSame($expected, $this->client()->convertToPdf('@NASA')->filename);
    }

    public function testReplies(): void
    {
        $this->queueJson(Fixtures::repliesResult());

        $result = $this->client()->replies('https://x.com/NASA/status/20');

        $this->assertSame('/api/v1/replies', $this->lastRequest()->getUri()->getPath());
        $this->assertSame(['url' => 'https://x.com/NASA/status/20'], $this->query($this->lastRequest()));
        $this->assertCount(1, $result->replies);
    }

    public function testCredits(): void
    {
        $this->queueJson(Fixtures::creditBalance());

        $balance = $this->client()->credits();

        $this->assertSame('/api/v1/credits', $this->lastRequest()->getUri()->getPath());
        $this->assertSame(3045, $balance->total);
        $this->assertSame(3000, $balance->plan->granted);
        $this->assertSame(45, $balance->purchased->remaining);
        $this->assertSame('2027', $balance->plan->expiresAt?->format('Y'));
    }

    public function testSwapProfileStripsTheAtSign(): void
    {
        $this->queueBody('# NASA', 'text/markdown; charset=utf-8');

        $document = $this->client()->swapProfile('@NASA', new ConvertOptions(max: 3));

        $this->assertSame('/api/v1/swap/NASA', $this->lastRequest()->getUri()->getPath());
        $this->assertSame(['max' => '3'], $this->query($this->lastRequest()));
        $this->assertSame('# NASA', $document->body);
    }

    public function testSwapPostAsJson(): void
    {
        $this->queueJson(Fixtures::convertResult());

        $document = $this->client()->swapPost('NASA', '20', new ConvertOptions(format: Format::Json, scope: Scope::Post));

        $this->assertSame('/api/v1/swap/NASA/status/20', $this->lastRequest()->getUri()->getPath());
        $this->assertSame(['scope' => 'post', 'format' => 'json'], $this->query($this->lastRequest()));
        $this->assertSame('Hello', $document->toConvertResult()->title);
    }

    public function testMarkdownDocumentIsNotAConvertResult(): void
    {
        $this->queueBody('# Hello', 'text/markdown');
        $document = $this->client()->swapPost('NASA', '20');

        $this->expectException(UnexpectedResponseException::class);
        $document->toConvertResult();
    }

    public function testErrorsCarryStatusCodeMessageAndDetails(): void
    {
        $this->queueError(402, 'LIMIT_REACHED', details: ['reason' => 'INSUFFICIENT_CREDITS', 'required' => 5, 'balance' => 0]);

        try {
            $this->client()->replies('https://x.com/a/status/1');
            $this->fail('Expected an ApiException');
        } catch (ApiException $e) {
            $this->assertSame(402, $e->status);
            $this->assertSame(ErrorCode::LIMIT_REACHED, $e->errorCode);
            $this->assertSame('Nope', $e->getMessage());
            $this->assertNull($e->retryAfterSec);
            $this->assertSame('INSUFFICIENT_CREDITS', $e->details['reason']);
        }
        $this->assertCount(1, $this->http->getRequests());
        $this->assertSame([], $this->sleeps);
    }

    /** @return iterable<string, array{int, string}> */
    public static function clientErrors(): iterable
    {
        yield '400' => [400, 'INVALID_INPUT'];
        yield '401' => [401, 'UNAUTHORIZED'];
        yield '403' => [403, 'PROTECTED'];
        yield '404' => [404, 'NOT_FOUND'];
        yield '410' => [410, 'SUSPENDED'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('clientErrors')]
    public function testClientErrorsAreNotRetried(int $status, string $code): void
    {
        $this->queueError($status, $code);

        try {
            $this->client()->credits();
            $this->fail('Expected an ApiException');
        } catch (ApiException $e) {
            $this->assertSame($status, $e->status);
            $this->assertSame($code, $e->errorCode);
        }
        $this->assertCount(1, $this->http->getRequests());
    }

    public function testRateLimitWaitsForRetryAfterSec(): void
    {
        $this->queueError(429, 'RATE_LIMITED', 7);
        $this->queueJson(Fixtures::creditBalance());

        $this->assertSame(3045, $this->client()->credits()->total);
        $this->assertSame([7.0], $this->sleeps);
    }

    public function testRetryAfterHeaderIsUsedWhenTheBodyHasNone(): void
    {
        $this->http->addResponse(new Response(429, ['retry-after' => '3'], 'slow down'));
        $this->queueJson(Fixtures::creditBalance());

        $this->client()->credits();

        $this->assertSame([3.0], $this->sleeps);
    }

    public function testLongRetryAfterIsThrownInsteadOfWaiting(): void
    {
        $this->queueError(429, 'RATE_LIMITED', 3600);

        try {
            $this->client()->credits();
            $this->fail('Expected an ApiException');
        } catch (ApiException $e) {
            $this->assertSame(3600, $e->retryAfterSec);
        }
        $this->assertSame([], $this->sleeps);
    }

    public function testServerErrorsBackOffExponentiallyThenThrow(): void
    {
        $this->queueError(500, 'INTERNAL');
        $this->queueError(502, 'UPSTREAM');
        $this->queueError(503, 'SERVICE_UNAVAILABLE');

        try {
            $this->client()->credits();
            $this->fail('Expected an ApiException');
        } catch (ApiException $e) {
            $this->assertSame(503, $e->status);
        }
        $this->assertCount(3, $this->http->getRequests());
        $this->assertCount(2, $this->sleeps);
        $this->assertGreaterThanOrEqual(0.375, $this->sleeps[0]);
        $this->assertLessThanOrEqual(0.5, $this->sleeps[0]);
        $this->assertGreaterThanOrEqual(0.75, $this->sleeps[1]);
        $this->assertLessThanOrEqual(1.0, $this->sleeps[1]);
    }

    public function testPostBodyIsResentOnRetry(): void
    {
        $this->queueError(502, 'UPSTREAM', 1);
        $this->queueJson(Fixtures::convertResult());

        $this->client()->convert('@NASA');

        $requests = $this->http->getRequests();
        $this->assertCount(2, $requests);
        $this->assertSame('{"url":"@NASA"}', (string) $requests[1]->getBody());
        $this->assertSame([1.0], $this->sleeps);
    }

    public function testNetworkErrorsAreRetried(): void
    {
        $this->http->addException(new ConnectException('timed out', new Request('GET', 'https://api.test')));
        $this->queueJson(Fixtures::creditBalance());

        $this->assertSame(3045, $this->client()->credits()->total);
        $this->assertCount(1, $this->sleeps);
    }

    public function testNetworkErrorIsThrownAfterTheLastRetry(): void
    {
        $failure = new ConnectException('refused', new Request('GET', 'https://api.test'));
        $this->http->addException($failure);
        $this->http->addException($failure);

        try {
            $this->client(1)->credits();
            $this->fail('Expected a NetworkException');
        } catch (NetworkException $e) {
            $this->assertSame($failure, $e->getPrevious());
        }
        $this->assertCount(2, $this->http->getRequests());
    }

    public function testZeroRetries(): void
    {
        $this->queueError(500, 'INTERNAL');

        $this->expectException(ApiException::class);
        $this->client(0)->credits();
    }

    /** @return iterable<string, array{\Closure(Client): mixed, array<string, mixed>}> */
    public static function operations(): iterable
    {
        yield 'convert' => [static fn (Client $c) => $c->convert('@NASA'), Fixtures::convertResult()];
        yield 'replies' => [
            static fn (Client $c) => $c->replies('https://x.com/a/status/1'), Fixtures::repliesResult(),
        ];
        yield 'credits' => [static fn (Client $c) => $c->credits(), Fixtures::creditBalance()];
    }

    /**
     * @param \Closure(Client): mixed $call
     * @param array<string, mixed>    $result
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('operations')]
    public function testEveryOperationRetriesEveryTransientFailure(\Closure $call, array $result): void
    {
        $request = new Request('GET', 'https://api.test');
        $this->http->addException(new ConnectException('refused', $request));
        $this->http->addException(new ConnectException('timed out', $request));
        $this->http->addException(new RequestException('connection reset', $request));
        $this->http->addResponse(new Response(502, ['content-type' => 'text/html'], '<html>Bad gateway</html>'));
        $this->http->addResponse(new Response(429, [], 'slow down'));
        $this->queueError(503, 'SERVICE_UNAVAILABLE', 5, ['reason' => 'IN_PROGRESS']);
        $this->queueJson($result);

        $call($this->client(6));

        $this->assertCount(7, $this->http->getRequests());
        $this->assertCount(6, $this->sleeps);
        $this->assertSame(5.0, $this->sleeps[5]);
    }

    public function testUnsupportedIsNotRetried(): void
    {
        $this->queueError(501, 'UNSUPPORTED');

        try {
            $this->client()->credits();
            $this->fail('Expected an ApiException');
        } catch (ApiException $e) {
            $this->assertSame(501, $e->status);
        }
        $this->assertCount(1, $this->http->getRequests());
    }

    public function testNonJsonErrorPage(): void
    {
        $this->http->addResponse(new Response(502, ['content-type' => 'text/html'], '<html>Bad gateway</html>'));

        try {
            $this->client(0)->credits();
            $this->fail('Expected an ApiException');
        } catch (ApiException $e) {
            $this->assertSame(502, $e->status);
            $this->assertNull($e->errorCode);
            $this->assertSame('The API answered with HTTP 502', $e->getMessage());
        }
    }

    public function testHtmlOnSuccessIsRejected(): void
    {
        $this->queueBody('<html></html>', 'text/html');

        $this->expectException(UnexpectedResponseException::class);
        $this->client()->credits();
    }

    public function testHtmlDocumentOnSuccessIsRejected(): void
    {
        $this->queueBody('<html></html>', 'text/html');

        $this->expectException(UnexpectedResponseException::class);
        $this->client()->convertToPdf('@NASA');
    }

    public function testMissingFieldIsReported(): void
    {
        $this->queueJson(['total' => 1]);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('unlimited');
        $this->client()->credits();
    }

    /** @return iterable<string, array{\Closure(Client): mixed}> */
    public static function invalidCalls(): iterable
    {
        yield 'pdf via convert' => [static fn (Client $c) => $c->convert('@a', new ConvertOptions(format: Format::Pdf))];
        yield 'json via text' => [static fn (Client $c) => $c->convertToText('@a', new ConvertOptions(format: Format::Json))];
        yield 'markdown via pdf' => [static fn (Client $c) => $c->convertToPdf('@a', new ConvertOptions(format: Format::Markdown))];
        yield 'path in handle' => [static fn (Client $c) => $c->swapProfile('../credits')];
        yield 'bad post id' => [static fn (Client $c) => $c->swapPost('NASA', '20/..')];
    }

    /** @param \Closure(Client): mixed $call */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidCalls')]
    public function testInvalidCallsSendNothing(\Closure $call): void
    {
        try {
            $call($this->client());
            $this->fail('Expected an InvalidArgumentException');
        } catch (InvalidArgumentException) {
            $this->assertSame([], $this->http->getRequests());
        }
    }
}
