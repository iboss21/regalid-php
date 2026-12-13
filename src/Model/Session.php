<?php

declare(strict_types=1);

namespace RegalID\Model;

/** One verification of one person (GET /v1/sessions/{id}, list items, webhook data). */
final class Session extends Model
{
    public const CREATED = 'created';
    public const STARTED = 'started';
    public const PROCESSING = 'processing';
    public const APPROVED = 'approved';
    public const DECLINED = 'declined';
    public const REVIEW = 'review';
    public const EXPIRED = 'expired';

    public readonly string $id;
    public readonly ?string $reference;
    public readonly string $status;
    public readonly string $mode;
    /** @var list<string> */
    public readonly array $checks;
    public readonly ?int $workflowId;
    public readonly ?int $workflowVersion;
    public readonly ?string $created;
    public readonly ?string $finished;
    public readonly ?string $url;
    /** @var array<string, mixed>|null */
    public readonly ?array $metadata;
    public readonly bool $purged;
    /** @var array<string, mixed>|null Present on get and in webhooks, not in lists. */
    public readonly ?array $result;
    /** @var array{by: ?string, note: ?string}|null */
    public readonly ?array $review;

    /** @param array<string, mixed> $raw */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = (string) ($raw['id'] ?? '');
        $this->reference = isset($raw['reference']) ? (string) $raw['reference'] : null;
        $this->status = (string) ($raw['status'] ?? '');
        $this->mode = (string) ($raw['mode'] ?? '');
        $this->checks = array_values((array) ($raw['checks'] ?? []));
        $this->workflowId = isset($raw['workflow_id']) ? (int) $raw['workflow_id'] : null;
        $this->workflowVersion = isset($raw['workflow_version']) ? (int) $raw['workflow_version'] : null;
        $this->created = $raw['created'] ?? null;
        $this->finished = $raw['finished'] ?? null;
        $this->url = $raw['url'] ?? null;
        $this->metadata = is_array($raw['metadata'] ?? null) ? $raw['metadata'] : null;
        $this->purged = (bool) ($raw['purged'] ?? false);
        $this->result = is_array($raw['result'] ?? null) ? $raw['result'] : null;
        $this->review = is_array($raw['review'] ?? null) ? $raw['review'] : null;
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::APPROVED, self::DECLINED, self::REVIEW, self::EXPIRED], true);
    }
}
