<?php

declare(strict_types=1);

namespace RegalID\Tests\Integration;

use PHPUnit\Framework\TestCase;
use RegalID\Exception\NotFoundException;
use RegalID\Exception\SignatureVerificationException;
use RegalID\RegalID;

/** Runs against a real engine (sdks/testing/up.sh). Skipped unless REGALID_IT=1. */
final class EngineTest extends TestCase
{
    public function testFullFlow(): void
    {
        if (getenv('REGALID_IT') !== '1') {
            $this->markTestSkipped('set REGALID_IT=1 to run against a test engine');
        }
        $rid = new RegalID((string) getenv('REGALID_TEST_KEY'), ['base_url' => (string) getenv('REGALID_BASE_URL')]);
        $ref = 'it-php-' . bin2hex(random_bytes(6));
        $key = RegalID::newIdempotencyKey();

        $s1 = $rid->sessions->create(['reference' => $ref, 'checks' => ['id']], ['idempotency_key' => $key]);
        $this->assertStringStartsWith('tst_', $s1->id);
        $this->assertSame('test', $s1->mode);
        $s2 = $rid->sessions->create(['reference' => $ref, 'checks' => ['id']], ['idempotency_key' => $key]);
        $this->assertSame($s1->id, $s2->id, 'same Idempotency-Key must return the same session');

        $got = $rid->sessions->get($s1->id);
        $this->assertSame('created', $got->status);
        $this->assertSame($ref, $got->reference);

        $ids = array_map(fn ($s) => $s->id, $rid->sessions->list(['limit' => 5])->data);
        $this->assertContains($s1->id, $ids);
        $this->assertGreaterThanOrEqual(1, count($rid->workflows->list()));

        try {
            $rid->sessions->get('tst_does_not_exist');
            $this->fail('expected NotFoundException');
        } catch (NotFoundException $e) {
            $this->assertSame(404, $e->status);
        }

        $this->assertSame('approved', $rid->sessions->simulate($s1->id, 'approved')->status);

        [$body, $header] = $this->waitHook($s1->id);
        $secret = (string) getenv('REGALID_WEBHOOK_SECRET');
        $ev = $rid->webhooks->constructEvent($body, $header, $secret);
        $this->assertSame('session.finished', $ev['event']);
        $this->assertSame($s1->id, $ev['session']->id);
        $this->assertSame('approved', $ev['session']->status);
        try {
            $rid->webhooks->verify($body, $header, 'whsec_wrong');
            $this->fail('wrong secret must fail');
        } catch (SignatureVerificationException $e) {
            $this->assertSame('signature_mismatch', $e->reason);
        }
    }

    /** @return array{string, string} */
    private function waitHook(string $sid): array
    {
        $dir = (string) getenv('REGALID_HOOK_DIR');
        $deadline = microtime(true) + 30;
        while (microtime(true) < $deadline) {
            foreach (glob($dir . '/*.json') ?: [] as $f) {
                $h = json_decode((string) @file_get_contents($f), true);
                if (!is_array($h) || ($h['headers']['x-regalid-event'] ?? '') !== 'session.finished') {
                    continue;
                }
                $body = base64_decode((string) $h['body_b64']);
                if (str_contains($body, $sid)) {
                    return [$body, (string) $h['headers']['x-regalid-signature']];
                }
            }
            usleep(500_000);
        }
        $this->fail("no session.finished webhook for $sid");
    }
}
