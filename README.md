# TwitterViewer for PHP

Official PHP client for the [TwitterViewer API](https://twitterviewer.ai/docs/api): read public X (Twitter) posts, threads, profiles and replies as JSON, Markdown, text or PDF. All access is read-only. TwitterViewer is an independent service, not the official X API.

## Installation

Requires PHP 8.1 or later.

```bash
composer require twitterviewer/twitterviewer
```

HTTP goes through any [PSR-18](https://www.php-fig.org/psr/psr-18/) client with [PSR-17](https://www.php-fig.org/psr/psr-17/) factories, found by `php-http/discovery`. If your project has none, allow the discovery Composer plugin when asked, or install one yourself:

```bash
composer require guzzlehttp/guzzle
```

## Quickstart

The API needs a Plus plan: every call from an account without it fails with `402 LIMIT_REACHED` and `details.reason` = `PLUS_REQUIRED` (API, MCP and CLI access are all part of Plus). Create an API key at <https://twitterviewer.ai/account/api> and export it as `TWITTERVIEWER_API_KEY`.

```php
<?php

require 'vendor/autoload.php';

use TwitterViewer\Client;

$client = new Client(); // or new Client(apiKey: 'tv_live_...')

$thread = $client->convert('https://x.com/jack/status/20');

echo $thread->markdown, PHP_EOL;
echo "charged {$thread->credits->charged}, {$thread->credits->remaining} left", PHP_EOL;
```

## Configuration

| Argument | Default | Meaning |
| --- | --- | --- |
| `apiKey` | `TWITTERVIEWER_API_KEY` | Required. |
| `baseUrl` | `TWITTERVIEWER_BASE_URL`, then `https://twitterviewer.ai` | |
| `timeout` | 90 seconds | Per attempt. Applies to the Guzzle or Symfony HttpClient instance this library creates. |
| `maxRetries` | 2 | Retries after a transient failure; see [Errors and retries](#errors-and-retries). `0` disables them. |
| `httpClient`, `requestFactory`, `streamFactory` | discovered | Inject your own PSR-18 / PSR-17 objects. Set timeouts on your client; passing `timeout` too throws. |
| `sleeper` | `usleep` | `function (float $seconds): void`, called between retries. |

If neither Guzzle nor Symfony HttpClient is installed, the discovered client keeps its own timeout.

## Methods

### Convert

`$url` is a link to an X post or profile, or an `@handle`. Profile links return recent posts.

```php
use TwitterViewer\ConvertOptions;
use TwitterViewer\Format;
use TwitterViewer\Paper;
use TwitterViewer\Scope;
use TwitterViewer\Stats;

// Structured result (POST /api/v1/convert)
$result = $client->convert('https://x.com/jack/status/20', new ConvertOptions(scope: Scope::Conversation));
foreach ($result->posts as $post) {
    echo $post->author->handle, ': ', $post->text, PHP_EOL;
}

// The same through GET /api/v1/convert
$profile = $client->convertByQuery('@NASA', new ConvertOptions(max: 50, reposts: true));

// Only the document body: Markdown (default), Obsidian Markdown or plain text
$document = $client->convertToText('@NASA', new ConvertOptions(format: Format::Obsidian, stats: Stats::Off));
file_put_contents('nasa.md', $document->body);

// PDF, rendered by the server
$pdf = $client->convertToPdf('https://x.com/jack/status/20', new ConvertOptions(paper: Paper::Letter));
file_put_contents('thread.pdf', $pdf->body);
echo $pdf->filename;
```

| Option | Values | Server default |
| --- | --- | --- |
| `scope` | `Scope::Thread`, `Post`, `Conversation` (post links) | `Thread` |
| `format` | depends on the method | |
| `stats` | `Stats::All`, `Root`, `Off` | `All` |
| `max` | 1 to 200 (profile links) | 20 |
| `replies` | include replies (profile links) | `false` |
| `reposts` | include reposts (profile links) | `false` |
| `paper` | `Paper::A4`, `Letter` (PDF) | `A4` |

A `Document` has `body`, `contentType`, `filename` (PDF), `creditsCharged`, `creditsRemaining`, `rateLimitRemaining` and `postsReturned` (Markdown and text).

### Replies

```php
$result = $client->replies('https://x.com/jack/status/20', max: 50);
foreach ($result->replies as $reply) {
    echo $reply->text, PHP_EOL;
}
```

### Credits

```php
$balance = $client->credits(); // costs no credits
echo $balance->total, ' ', $balance->plan->remaining, ' ', $balance->purchased->remaining;
```

### Domain swap

The same conversion addressed like an x.com URL. Returns a Markdown `Document` unless `format` says otherwise.

```php
$markdown = $client->swapProfile('NASA', new ConvertOptions(max: 10))->body;
$text = $client->swapPost('jack', '20', new ConvertOptions(format: Format::Text))->body;
$data = $client->swapPost('jack', '20', new ConvertOptions(format: Format::Json))->toConvertResult();
```

## Errors and retries

Every exception implements `TwitterViewer\Exception\TwitterViewerException`.

| Exception | When |
| --- | --- |
| `ApiException` | Non-2xx answer. Has `status`, `errorCode`, `retryAfterSec`, `details`. |
| `NetworkException` | No response (DNS, connection, TLS, timeout). |
| `UnexpectedResponseException` | A 2xx body that cannot be read, usually a wrong base URL. |
| `InvalidArgumentException` | A value that can never work; nothing was sent. |

```php
use TwitterViewer\ErrorCode;
use TwitterViewer\Exception\ApiException;

try {
    $client->replies('https://x.com/jack/status/20');
} catch (ApiException $e) {
    if ($e->errorCode === ErrorCode::LIMIT_REACHED) {
        echo $e->details['reason']; // PLUS_REQUIRED or INSUFFICIENT_CREDITS
    }
}
```

Every method is retried the same way, up to `maxRetries` times:

- **429 and 5xx**, with or without an API error body (gateway error pages included).
- **Network errors**: failed connections, timeouts and dropped connections.

How retrying behaves:

- The wait is `retryAfterSec` when the server sends it, otherwise exponential backoff (about 0.5 s, 1 s, 2 s, at most 8 s).
- While an identical request is still running, the API waits for it; after a minute it answers 503 with `details.reason` = `IN_PROGRESS` and `retryAfterSec`, which is retried like any other 503.
- 402, other 4xx answers and 501 (`UNSUPPORTED`) are never retried.
- A wait longer than 120 seconds is not performed; the exception is thrown with `retryAfterSec` set.

Retrying does not cost credits twice: see [Credits](#credits).

## Credits

**1 credit = 1 post returned.** A quoted post counts as one more post; author profiles are free. Errors and empty results are free.

A repeated request by the same account within 10 minutes returns the first result and is not charged again, so retrying is safe. The same request means:

- convert and swap: the same link (case-insensitive) with the same scope, `max`, `replies` and `reposts`. Format and stats do not matter; PDF is tracked separately.
- replies: the same post id and `max`.

If that result was partial (limited by the balance, or a free website preview of a conversion) and the account now has credits, the request is treated as new and charged. Every authenticated request, including `credits()`, counts toward the per-minute rate limit. Full rules: <https://twitterviewer.ai/docs/api>.

## Development

```bash
composer install
composer lint
composer test
```

Integration tests are skipped unless both variables are set (they spend a few credits):

```bash
TWITTERVIEWER_BASE_URL=http://localhost:3400 TWITTERVIEWER_API_KEY=tv_live_... composer test
```

`openapi.json` is the contract; a test fails when an operation has no method.

## License

MIT
