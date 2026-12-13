<?php

declare(strict_types=1);

namespace RegalID\Service;

use RegalID\RegalID;

/** @internal */
abstract class Service
{
    public function __construct(protected readonly RegalID $client)
    {
    }

    /** @param array<string, mixed> $opts per-request options: idempotency_key */
    protected static function idem(array $opts): array
    {
        return isset($opts['idempotency_key']) ? ['idempotency_key' => (string) $opts['idempotency_key']] : [];
    }
}
