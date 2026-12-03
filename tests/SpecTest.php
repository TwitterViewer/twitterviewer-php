<?php

declare(strict_types=1);

namespace TwitterViewer\Tests;

use TwitterViewer\Client;
use TwitterViewer\ConvertOptions;
use TwitterViewer\ErrorCode;
use TwitterViewer\Format;

/**
 * Fails when the vendored openapi.json and the client drift apart.
 */
final class SpecTest extends ClientTestCase
{
    private const VENDORED = __DIR__ . '/../openapi.json';

    /** @return array<string, mixed> */
    private static function spec(): array
    {
        return json_decode((string) file_get_contents(self::VENDORED), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testVendoredSpecMatchesTheSharedOne(): void
    {
        $shared = __DIR__ . '/../../openapi.json';
        if (!is_file($shared)) {
            $this->markTestSkipped('No shared openapi.json next to the repository');
        }

        $this->assertJsonFileEqualsJsonFile($shared, self::VENDORED);
    }

    public function testEveryOperationHasAMethodThatCallsIt(): void
    {
        $text = ['text/markdown; charset=utf-8', '# x'];
        $calls = [
            'convert' => [Fixtures::convertResult(), static fn (Client $c) => $c->convert('@NASA')],
            'convertByQuery' => [Fixtures::convertResult(), static fn (Client $c) => $c->convertByQuery('@NASA')],
            'listReplies' => [Fixtures::repliesResult(), static fn (Client $c) => $c->replies('https://x.com/a/status/1')],
            'getCredits' => [Fixtures::creditBalance(), static fn (Client $c) => $c->credits()],
            'swapProfile' => [$text, static fn (Client $c) => $c->swapProfile('NASA')],
            'swapPost' => [$text, static fn (Client $c) => $c->swapPost('NASA', '20', new ConvertOptions(format: Format::Markdown))],
        ];

        $seen = [];
        foreach (self::spec()['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                if (in_array('CLI login', $operation['tags'], true)) {
                    continue;
                }
                $id = $operation['operationId'];
                $this->assertArrayHasKey($id, $calls, "No client method for operation $id");
                [$response, $call] = $calls[$id];
                array_is_list($response)
                    ? $this->queueBody($response[1], $response[0])
                    : $this->queueJson($response);

                $call($this->client());

                $request = $this->lastRequest();
                $pattern = '#^' . preg_replace('/\{[^}]+\}/', '[^/]+', $path) . '$#';
                $this->assertSame(strtoupper($method), $request->getMethod(), $id);
                $this->assertMatchesRegularExpression($pattern, $request->getUri()->getPath(), $id);
                $seen[] = $id;
            }
        }
        $this->assertEqualsCanonicalizing(array_keys($calls), $seen);
    }

    public function testErrorCodesMatch(): void
    {
        $constants = (new \ReflectionClass(ErrorCode::class))->getConstants();

        $this->assertEqualsCanonicalizing(self::spec()['components']['schemas']['ErrorCode']['enum'], array_values($constants));
    }

    public function testConvertOptionsCoverTheConvertRequest(): void
    {
        $properties = array_keys(self::spec()['components']['schemas']['ConvertRequest']['properties']);
        $options = array_map(
            static fn (\ReflectionProperty $p): string => $p->getName(),
            (new \ReflectionClass(ConvertOptions::class))->getProperties(),
        );

        $this->assertEqualsCanonicalizing($properties, ['url', ...$options]);
    }
}
