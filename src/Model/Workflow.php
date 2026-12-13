<?php

declare(strict_types=1);

namespace RegalID\Model;

/** A saved set of checks and rules (GET /v1/workflows). */
final class Workflow extends Model
{
    public readonly int $id;
    public readonly string $name;
    public readonly int $version;
    /** @var list<string> */
    public readonly array $checks;
    /** @var list<string> */
    public readonly array $docTypes;
    public readonly bool $default;

    /** @param array<string, mixed> $raw */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = (int) ($raw['id'] ?? 0);
        $this->name = (string) ($raw['name'] ?? '');
        $this->version = (int) ($raw['version'] ?? 0);
        $this->checks = array_values((array) ($raw['checks'] ?? []));
        $this->docTypes = array_values((array) ($raw['doc_types'] ?? []));
        $this->default = (bool) ($raw['default'] ?? false);
    }
}
