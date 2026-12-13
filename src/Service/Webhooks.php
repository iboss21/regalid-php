<?php

declare(strict_types=1);

namespace RegalID\Service;

use RegalID\Webhook;

/** $rid->webhooks: instance access to RegalID\Webhook. */
final class Webhooks
{
    /** @throws \RegalID\Exception\SignatureVerificationException */
    public function verify(string $payload, string $header, string $secret, int $tolerance = Webhook::DEFAULT_TOLERANCE, ?int $now = null): void
    {
        Webhook::verify($payload, $header, $secret, $tolerance, $now);
    }

    /**
     * @return array{event: string, data: array<string, mixed>, session: ?\RegalID\Model\Session}
     * @throws \RegalID\Exception\SignatureVerificationException
     */
    public function constructEvent(string $payload, string $header, string $secret, int $tolerance = Webhook::DEFAULT_TOLERANCE, ?int $now = null): array
    {
        return Webhook::constructEvent($payload, $header, $secret, $tolerance, $now);
    }
}
