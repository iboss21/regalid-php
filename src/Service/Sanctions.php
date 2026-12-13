<?php

declare(strict_types=1);

namespace RegalID\Service;

/** POST /v1/sanctions */
final class Sanctions extends Service
{
    /**
     * @param array{name: string, dob?: string, country?: string} $params
     * @param array{idempotency_key?: string} $opts
     * @return array<string, mixed>
     */
    public function screen(array $params, array $opts = []): array
    {
        return $this->client->request('POST', '/v1/sanctions', [], ['json' => $params] + self::idem($opts));
    }
}
