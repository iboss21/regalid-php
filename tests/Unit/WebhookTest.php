<?php

declare(strict_types=1);

namespace RegalID\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RegalID\Exception\SignatureVerificationException;
use RegalID\RegalID;
use RegalID\Webhook;

final class WebhookTest extends TestCase
{
    /** @return array<string, array{array<string, mixed>}> */
    public static function vectors(): array
    {
        $f = json_decode((string) file_get_contents(__DIR__ . '/../../../testdata/webhook-vectors.json'), true, 512, JSON_THROW_ON_ERROR);
        $out = [];
        foreach ($f['vectors'] as $v) {
            $out[$v['name']] = [$v];
        }
        return $out;
    }

    public function testVectorFileHas21(): void
    {
        $this->assertCount(21, self::vectors());
    }

    #[DataProvider('vectors')]
    public function testVector(array $v): void
    {
        try {
            Webhook::verify($v['body'], $v['header'], $v['secret'], $v['tolerance'], $v['now']);
            $this->assertTrue($v['valid'], 'expected failure ' . $v['error']);
        } catch (SignatureVerificationException $e) {
            $this->assertFalse($v['valid'], 'unexpected failure: ' . $e->reason);
            $this->assertSame($v['error'], $e->reason);
        }
    }

    public function testConstructEventViaClient(): void
    {
        $v = self::vectors()['valid relay body'][0];
        $rid = new RegalID('rid_test_x', ['http_client' => new MockClient()]);
        $e = $rid->webhooks->constructEvent($v['body'], $v['header'], $v['secret'], 300, $v['now']);
        $this->assertSame('session.approved', $e['event']);
        $this->assertSame('approved', $e['session']->status);
        $this->assertSame('user_4821', $e['data']['reference']);
    }

    public function testDefaultClockRejectsOldVector(): void
    {
        $v = self::vectors()['valid relay body'][0];
        $this->expectException(SignatureVerificationException::class);
        Webhook::verify($v['body'], $v['header'], $v['secret']);
    }
}
