<?php

declare(strict_types=1);

namespace RegalID\Service;

/** POST /v1/aml/screen (PEP and sanctions) */
final class Aml extends Service
{
    /**
     * @param array{name: string, birth_date?: string, country?: string} $params
     * @param array{idempotency_key?: string} $opts
     * @return array<string, mixed>
     */
    public function screen(array $params, array $opts = []): array
    {
        return $this->client->request('POST', '/v1/aml/screen', [], ['json' => $params] + self::idem($opts));
    }
}
