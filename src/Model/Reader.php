<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

use TwitterViewer\Exception\UnexpectedResponseException;

/**
 * Typed access to one decoded JSON object. Unknown keys are ignored, so new API fields do not break older clients.
 *
 * @internal
 */
final class Reader
{
    /**
     * @param array<array-key, mixed> $data
     */
    public function __construct(private readonly array $data)
    {
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function string(string $key): string
    {
        return $this->nullableString($key) ?? throw $this->invalid($key);
    }

    public function nullableString(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return $value === null || is_string($value) ? $value : throw $this->invalid($key);
    }

    public function int(string $key): int
    {
        return $this->nullableInt($key) ?? throw $this->invalid($key);
    }

    public function nullableInt(string $key): ?int
    {
        $value = $this->data[$key] ?? null;

        return $value === null || is_int($value) ? $value : throw $this->invalid($key);
    }

    public function nullableFloat(string $key): ?float
    {
        $value = $this->data[$key] ?? null;
        if (is_int($value)) {
            return (float) $value;
        }

        return $value === null || is_float($value) ? $value : throw $this->invalid($key);
    }

    public function bool(string $key): bool
    {
        return $this->nullableBool($key) ?? throw $this->invalid($key);
    }

    public function nullableBool(string $key): ?bool
    {
        $value = $this->data[$key] ?? null;

        return $value === null || is_bool($value) ? $value : throw $this->invalid($key);
    }

    public function time(string $key): \DateTimeImmutable
    {
        return $this->nullableTime($key) ?? throw $this->invalid($key);
    }

    public function nullableTime(string $key): ?\DateTimeImmutable
    {
        $value = $this->nullableString($key);
        if ($value === null) {
            return null;
        }
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            throw $this->invalid($key);
        }
    }

    public function object(string $key): self
    {
        return $this->nullableObject($key) ?? throw $this->invalid($key);
    }

    public function nullableObject(string $key): ?self
    {
        $value = $this->data[$key] ?? null;
        if ($value === null) {
            return null;
        }

        return is_array($value) ? new self($value) : throw $this->invalid($key);
    }

    /**
     * @template T
     *
     * @param callable(self): T $map
     *
     * @return list<T>
     */
    public function objects(string $key, callable $map): array
    {
        $items = [];
        foreach ($this->list($key) as $item) {
            $items[] = $map(is_array($item) ? new self($item) : throw $this->invalid($key));
        }

        return $items;
    }

    /**
     * @return list<string>
     */
    public function strings(string $key): array
    {
        $items = [];
        foreach ($this->list($key) as $item) {
            $items[] = is_string($item) ? $item : throw $this->invalid($key);
        }

        return $items;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function list(string $key): array
    {
        $value = $this->data[$key] ?? null;

        return is_array($value) ? $value : throw $this->invalid($key);
    }

    private function invalid(string $key): UnexpectedResponseException
    {
        return new UnexpectedResponseException(sprintf('Unexpected API response: field "%s" is missing or has the wrong type', $key));
    }
}
