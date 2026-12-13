<?php

declare(strict_types=1);

namespace RegalID;

use RegalID\Exception\SignatureVerificationException;

/**
 * Verifies Regal ID webhooks. Header X-RegalID-Signature: "t=<unix seconds>,v1=<hex>",
 * v1 = hex(HMAC-SHA256(secret, t . "." . rawBody)). Matches engine/server.py sign().
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'X-RegalID-Signature';
    public const DEFAULT_TOLERANCE = 300;

    /**
     * @param string $payload   the raw request body, exactly as received (file_get_contents('php://input'))
     * @param int    $tolerance seconds; 0 turns the timestamp check off
     * @param int|null $now     unix time to check against (tests); defaults to time()
     * @throws SignatureVerificationException
     */
    public static function verify(string $payload, string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): void
    {
        $t = null;
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) {
                continue;
            }
            if ($kv[0] === 't') {
                $t = $kv[1];
            } elseif ($kv[0] === 'v1') {
                $sigs[] = $kv[1];
            }
        }
        if ($t === null || $t === '' || $sigs === []) {
            throw new SignatureVerificationException(SignatureVerificationException::MALFORMED_HEADER, 'Signature header must contain t and v1');
        }
        if (!ctype_digit($t)) {
            throw new SignatureVerificationException(SignatureVerificationException::MALFORMED_HEADER, 't is not a unix timestamp');
        }
        if ($tolerance > 0 && abs(($now ?? time()) - (int) $t) > $tolerance) {
            throw new SignatureVerificationException(SignatureVerificationException::TIMESTAMP_OUT_OF_TOLERANCE, 'Timestamp is outside the tolerance');
        }
        $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
        $ok = false;
        foreach ($sigs as $s) {
            if (hash_equals($expected, $s)) {
                $ok = true;
            }
        }
        if (!$ok) {
            throw new SignatureVerificationException(SignatureVerificationException::SIGNATURE_MISMATCH, 'No v1 signature matches');
        }
    }

    /**
     * Verifies, then decodes the body. Returns ['event' => string, 'data' => array, 'session' => Model\Session|null].
     *
     * @return array{event: string, data: array<string, mixed>, session: ?Model\Session}
     * @throws SignatureVerificationException
     */
    public static function constructEvent(string $payload, string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): array
    {
        self::verify($payload, $header, $secret, $tolerance, $now);
        $j = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        $data = is_array($j['data'] ?? null) ? $j['data'] : [];
        return ['event' => (string) ($j['event'] ?? ''), 'data' => $data, 'session' => isset($data['id']) ? new Model\Session($data) : null];
    }
}
