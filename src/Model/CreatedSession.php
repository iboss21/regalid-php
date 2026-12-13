<?php

declare(strict_types=1);

namespace RegalID\Model;

/** Response of POST /v1/sessions. Send the person to $url. */
final class CreatedSession extends Model
{
    public readonly string $id;
    /** Null for a reuse-token session (finished at once). */
    public readonly ?string $url;
    public readonly string $status;
    public readonly string $mode;
    /** @var list<string> */
    public readonly array $checks;
    public readonly ?int $workflowId;
    public readonly ?int $workflowVersion;
    public readonly ?int $expiresInMinutes;
    public readonly bool $reused;

    /** @param array<string, mixed> $raw */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = (string) ($raw['id'] ?? '');
        $this->url = $raw['url'] ?? null;
        $this->status = (string) ($raw['status'] ?? '');
        $this->mode = (string) ($raw['mode'] ?? '');
        $this->checks = array_values((array) ($raw['checks'] ?? []));
        $this->workflowId = isset($raw['workflow_id']) ? (int) $raw['workflow_id'] : null;
        $this->workflowVersion = isset($raw['workflow_version']) ? (int) $raw['workflow_version'] : null;
        $this->expiresInMinutes = isset($raw['expires_in_minutes']) ? (int) $raw['expires_in_minutes'] : null;
        $this->reused = (bool) ($raw['reused'] ?? false);
    }
}
