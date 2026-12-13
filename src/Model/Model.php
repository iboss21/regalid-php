<?php

declare(strict_types=1);

namespace RegalID\Model;

/**
 * Base of the typed models. Every field the API returned stays available in $raw and through array access,
 * so new API fields work before the SDK names them.
 *
 * @implements \ArrayAccess<string, mixed>
 */
abstract class Model implements \ArrayAccess, \JsonSerializable
{
    /** @param array<string, mixed> $raw */
    public function __construct(public readonly array $raw)
    {
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists($offset, $this->raw);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->raw[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('Regal ID models are read-only');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('Regal ID models are read-only');
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }

    public function jsonSerialize(): mixed
    {
        return $this->raw;
    }
}
