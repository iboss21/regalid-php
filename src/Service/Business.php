<?php

declare(strict_types=1);

namespace RegalID\Service;

/** POST /v1/business (KYB on official registries) */
final class Business extends Service
{
    /**
     * @param array{name?: string, country?: string, registration_number?: string, lei?: string} $params
     * @param array{idempotency_key?: string} $opts
     * @return array<string, mixed>
     */
    public function verify(array $params, array $opts = []): array
    {
        return $this->client->request('POST', '/v1/business', [], ['json' => $params] + self::idem($opts));
    }
}
