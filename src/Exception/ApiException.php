<?php

declare(strict_types=1);

namespace RegalID\Exception;

/**
 * The API answered with an error status. Thrown as is for 5xx; subclasses for 4xx.
 * $message is the API's "detail".
 */
class ApiException extends RegalIDException
{
    /** @param array<string, mixed>|null $body */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly ?array $body = null,
        public readonly ?string $requestId = null,
        public readonly ?string $retryAfter = null,
        public readonly string $rawBody = '',
    ) {
        parent::__construct($message, $status);
    }

    /** @param array<string, string> $headers lower-case names */
    public static function fromResponse(int $status, string $raw, array $headers): self
    {
        $body = json_decode($raw, true);
        $body = is_array($body) ? $body : null;
        $message = self::detailText($body['detail'] ?? null) ?? ('HTTP ' . $status);
        $class = match (true) {
            $status === 400, $status === 422 => InvalidRequestException::class,
            $status === 401 => AuthenticationException::class,
            $status === 402 => InsufficientCreditException::class,
            $status === 403 => PermissionException::class,
            $status === 404 => NotFoundException::class,
            $status === 409 => ConflictException::class,
            $status === 429 => RateLimitException::class,
            default => self::class,
        };
        return new $class($message, $status, $body, $headers['x-request-id'] ?? null, $headers['retry-after'] ?? null, $raw);
    }

    private static function detailText(mixed $detail): ?string
    {
        if (is_string($detail)) {
            return $detail;
        }
        if (is_array($detail) && $detail !== []) {
            $parts = [];
            foreach ($detail as $d) {
                $parts[] = is_array($d) && isset($d['msg']) ? (string) $d['msg'] : json_encode($d);
            }
            return implode('; ', $parts);
        }
        return null;
    }
}
