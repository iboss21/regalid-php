<?php

declare(strict_types=1);

namespace RegalID\Service;

use RegalID\Model\Workflow;

/** /v1/workflows */
final class Workflows extends Service
{
    /** @return list<Workflow> */
    public function list(): array
    {
        $r = $this->client->request('GET', '/v1/workflows');
        return array_map(static fn (array $w) => new Workflow($w), array_values((array) ($r['data'] ?? [])));
    }
}
