<?php

declare(strict_types=1);

namespace RegalID\Model;

/**
 * One page of GET /v1/sessions, newest first.
 *
 * @implements \IteratorAggregate<int, Session>
 */
final class SessionList extends Model implements \IteratorAggregate, \Countable
{
    /** @var list<Session> */
    public readonly array $data;
    public readonly bool $hasMore;

    /** @param array<string, mixed> $raw */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->data = array_map(static fn (array $s) => new Session($s), array_values((array) ($raw['data'] ?? [])));
        $this->hasMore = (bool) ($raw['has_more'] ?? false);
    }

    /** Pass as `before` to get the next page. */
    public function lastId(): ?string
    {
        return $this->data === [] ? null : $this->data[count($this->data) - 1]->id;
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->data);
    }

    public function count(): int
    {
        return count($this->data);
    }
}
