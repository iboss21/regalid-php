<?php

declare(strict_types=1);

namespace RegalID\Service;

use RegalID\Model\CreatedSession;
use RegalID\Model\Session;
use RegalID\Model\SessionList;

/** /v1/sessions */
final class Sessions extends Service
{
    /**
     * Starts a verification. Params (all optional): reference, workflow_id, checks, callback_url, return_url,
     * language, metadata, reuse_token, reusable, min_age.
     *
     * @param array<string, mixed> $params
     * @param array{idempotency_key?: string} $opts
     */
    public function create(array $params = [], array $opts = []): CreatedSession
    {
        return new CreatedSession($this->client->request('POST', '/v1/sessions', [], ['json' => (object) $params] + self::idem($opts)));
    }

    public function get(string $id): Session
    {
        return new Session($this->client->request('GET', '/v1/sessions/' . rawurlencode($id)));
    }

    /** @param array{status?: string, limit?: int, before?: string} $params */
    public function list(array $params = []): SessionList
    {
        return new SessionList($this->client->request('GET', '/v1/sessions', $params));
    }

    /**
     * Every session matching $params, across pages.
     *
     * @param array{status?: string, limit?: int, before?: string} $params
     * @return \Generator<int, Session>
     */
    public function all(array $params = []): \Generator
    {
        while (true) {
            $page = $this->list($params);
            foreach ($page->data as $s) {
                yield $s;
            }
            if (!$page->hasMore || $page->lastId() === null) {
                return;
            }
            $params['before'] = $page->lastId();
        }
    }

    /** Approve or decline a finished session: ['status' => 'approved'|'declined', 'note' => '...']. */
    public function update(string $id, array $params): Session
    {
        return new Session($this->client->request('PATCH', '/v1/sessions/' . rawurlencode($id), [], ['json' => (object) $params]));
    }

    /**
     * Purges the session's personal data and images.
     *
     * @return array{id: string, purged: bool}
     */
    public function delete(string $id): array
    {
        return $this->client->request('DELETE', '/v1/sessions/' . rawurlencode($id));
    }

    /**
     * Test mode: finishes a tst_ session with approved, declined or review.
     *
     * @param array{idempotency_key?: string} $opts
     */
    public function simulate(string $id, string $status = 'approved', array $opts = []): Session
    {
        return new Session($this->client->request('POST', '/v1/sessions/' . rawurlencode($id) . '/simulate', [], ['json' => ['status' => $status]] + self::idem($opts)));
    }
}
