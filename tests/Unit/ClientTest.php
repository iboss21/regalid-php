<?php

declare(strict_types=1);

namespace RegalID\Tests\Unit;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\TestCase;
use RegalID\Exception;
use RegalID\Model\Session;
use RegalID\RegalID;

final class ClientTest extends TestCase
{
    /** @var list<float> */
    private array $slept = [];

    private function client(MockClient $m, array $opts = []): RegalID
    {
        $f = new HttpFactory();
        return new RegalID('rid_test_x', $opts + ['http_client' => $m, 'request_factory' => $f, 'stream_factory' => $f,
            'base_url' => 'https://engine.test/', 'sleep' => function (float $s): void { $this->slept[] = $s; }]);
    }

    public function testCreateSession(): void
    {
        $m = new MockClient(MockClient::json(200, ['id' => 'tst_1', 'url' => 'https://regalid.com/verify/tst_1', 'status' => 'created', 'mode' => 'test',
            'checks' => ['id'], 'workflow_id' => null, 'workflow_version' => null, 'expires_in_minutes' => 120]));
        $s = $this->client($m)->sessions->create(['reference' => 'u1', 'checks' => ['id'], 'metadata' => ['plan' => 'pro']], ['idempotency_key' => 'k1']);
        $this->assertSame('tst_1', $s->id);
        $this->assertSame('https://regalid.com/verify/tst_1', $s->url);
        $this->assertSame(120, $s->expiresInMinutes);
        $this->assertSame('test', $s['mode']);
        $r = $m->requests[0];
        $this->assertSame('POST', $r->getMethod());
        $this->assertSame('https://engine.test/v1/sessions', (string) $r->getUri());
        $this->assertSame('Bearer rid_test_x', $r->getHeaderLine('Authorization'));
        $this->assertSame('application/json', $r->getHeaderLine('Content-Type'));
        $this->assertSame('k1', $r->getHeaderLine('Idempotency-Key'));
        $this->assertSame(['reference' => 'u1', 'checks' => ['id'], 'metadata' => ['plan' => 'pro']], json_decode((string) $r->getBody(), true));
    }

    public function testEmptyCreateSendsObject(): void
    {
        $m = new MockClient(MockClient::json(200, ['id' => 'tst_2']));
        $this->client($m)->sessions->create();
        $this->assertSame('{}', (string) $m->requests[0]->getBody());
        $this->assertStringStartsWith('rid-php-', $m->requests[0]->getHeaderLine('Idempotency-Key'));
    }

    public function testRetriesWithSameKeyAndRetryAfter(): void
    {
        $m = new MockClient(
            MockClient::json(429, ['detail' => 'slow'], ['Retry-After' => '1']),
            MockClient::json(503, ['detail' => 'down']),
            MockClient::json(200, ['id' => 'tst_3']),
        );
        $s = $this->client($m)->sessions->create(['reference' => 'x']);
        $this->assertSame('tst_3', $s->id);
        $this->assertCount(3, $m->requests);
        $keys = array_map(fn ($r) => $r->getHeaderLine('Idempotency-Key'), $m->requests);
        $this->assertCount(1, array_unique($keys));
        $this->assertSame(1.0, $this->slept[0]);
        $this->assertGreaterThan(0, $this->slept[1]);
        $this->assertLessThanOrEqual(1.0, $this->slept[1]);
    }

    public function testRetriesConflict(): void
    {
        $m = new MockClient(MockClient::json(409, ['detail' => 'still processing'], ['Retry-After' => '2']), MockClient::json(200, ['id' => 'tst_4']));
        $this->assertSame('tst_4', $this->client($m)->sessions->simulate('tst_4', 'approved')->id);
    }

    public function testGivesUpAfterMaxRetries(): void
    {
        $m = new MockClient(MockClient::json(500, ['detail' => 'Internal error. It has been logged.']), MockClient::json(502, ['detail' => 'bad gw']));
        try {
            $this->client($m, ['max_retries' => 1])->sessions->get('x');
            $this->fail('no exception');
        } catch (Exception\ApiException $e) {
            $this->assertSame(Exception\ApiException::class, get_class($e));
            $this->assertSame(502, $e->status);
            $this->assertSame('bad gw', $e->getMessage());
            $this->assertCount(2, $m->requests);
        }
    }

    /** @return array<string, array{int, class-string}> */
    public static function errors(): array
    {
        return [
            '400' => [400, Exception\InvalidRequestException::class], '401' => [401, Exception\AuthenticationException::class],
            '402' => [402, Exception\InsufficientCreditException::class], '403' => [403, Exception\PermissionException::class],
            '404' => [404, Exception\NotFoundException::class], '422' => [422, Exception\InvalidRequestException::class],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('errors')]
    public function testTypedErrorsAreNotRetried(int $status, string $class): void
    {
        $m = new MockClient(MockClient::json($status, ['detail' => 'nope'], ['X-Request-Id' => 'req_1']));
        try {
            $this->client($m)->sessions->get('x');
            $this->fail('no exception');
        } catch (Exception\ApiException $e) {
            $this->assertInstanceOf($class, $e);
            $this->assertSame('nope', $e->getMessage());
            $this->assertSame($status, $e->status);
            $this->assertSame('req_1', $e->requestId);
            $this->assertSame(['detail' => 'nope'], $e->body);
            $this->assertCount(1, $m->requests);
        }
    }

    public function testRateLimitAfterRetries(): void
    {
        $m = new MockClient(...array_fill(0, 3, MockClient::json(429, ['detail' => 'Too many requests'], ['Retry-After' => '0'])));
        $this->expectException(Exception\RateLimitException::class);
        $this->client($m)->workflows->list();
    }

    public function testValidationDetailList(): void
    {
        $m = new MockClient(MockClient::json(422, ['detail' => [['loc' => ['body', 'a'], 'msg' => 'field required'], ['loc' => ['body', 'b'], 'msg' => 'field required']]]));
        $this->expectExceptionMessage('field required; field required');
        $this->client($m)->checks->faceMatch('a', 'b');
    }

    public function testConnectionErrorsRetriedThenThrown(): void
    {
        $req = new Request('GET', 'https://engine.test');
        $m = new MockClient(new ConnectException('refused', $req), new ConnectException('refused', $req), new ConnectException('refused', $req));
        try {
            $this->client($m)->sessions->list();
            $this->fail('no exception');
        } catch (Exception\ConnectionException $e) {
            $this->assertCount(3, $m->requests);
            $this->assertStringContainsString('refused', $e->getMessage());
        }
    }

    public function testListAndAutoPaging(): void
    {
        $m = new MockClient(
            MockClient::json(200, ['data' => [['id' => 's1', 'status' => 'approved'], ['id' => 's2', 'status' => 'approved']], 'has_more' => true]),
            MockClient::json(200, ['data' => [['id' => 's3', 'status' => 'approved']], 'has_more' => false]),
        );
        $ids = [];
        foreach ($this->client($m)->sessions->all(['status' => 'approved', 'limit' => 2]) as $s) {
            $this->assertInstanceOf(Session::class, $s);
            $ids[] = $s->id;
        }
        $this->assertSame(['s1', 's2', 's3'], $ids);
        $this->assertSame('status=approved&limit=2', $m->requests[0]->getUri()->getQuery());
        $this->assertSame('status=approved&limit=2&before=s2', $m->requests[1]->getUri()->getQuery());
    }

    public function testSessionModelAndOtherEndpoints(): void
    {
        $sess = ['id' => 'tst_9', 'reference' => 'r', 'status' => 'approved', 'mode' => 'test', 'checks' => ['id'], 'workflow_id' => 3, 'workflow_version' => 2,
            'created' => '2026-12-13T00:00:00Z', 'finished' => '2026-12-13T00:01:00Z', 'url' => 'u', 'metadata' => ['a' => 1], 'purged' => false,
            'result' => ['document' => ['first_name' => 'Test']], 'review' => ['by' => 'api', 'note' => 'ok'], 'future_field' => 'x'];
        $m = new MockClient(
            MockClient::json(200, $sess),
            MockClient::json(200, $sess),
            MockClient::json(200, ['id' => 'tst_9', 'purged' => true]),
            MockClient::json(200, ['data' => [['id' => 7, 'name' => 'KYC', 'version' => 2, 'checks' => ['id', 'face'], 'doc_types' => ['passport'], 'default' => true]]]),
            MockClient::json(200, ['matches' => []]),
            MockClient::json(200, ['found' => false]),
            MockClient::json(200, ['match_count' => 0]),
            MockClient::json(200, ['ok' => true, 'over_18' => true]),
            MockClient::json(200, ['ok' => false, 'reason' => 'mrz-unreadable']),
            MockClient::json(200, ['ok' => true, 'verdict' => 'match']),
        );
        $c = $this->client($m);
        $s = $c->sessions->get('tst_9');
        $this->assertTrue($s->isFinished());
        $this->assertSame(3, $s->workflowId);
        $this->assertSame('Test', $s->result['document']['first_name']);
        $this->assertSame('api', $s->review['by']);
        $this->assertSame('x', $s['future_field']);
        $c->sessions->update('tst_9', ['status' => 'approved', 'note' => 'ok']);
        $this->assertTrue($c->sessions->delete('tst_9')['purged']);
        $wf = $c->workflows->list();
        $this->assertSame(['passport'], $wf[0]->docTypes);
        $this->assertTrue($wf[0]->default);
        $c->sanctions->screen(['name' => 'John Doe', 'dob' => '1980-01-01']);
        $c->business->verify(['name' => 'Acme Ltd', 'country' => 'GB']);
        $c->aml->screen(['name' => 'John Doe']);
        $c->checks->ageBarcode("\xff\xd8jpeg");
        $c->checks->passportMrz("\xff\xd8jpeg");
        $this->assertSame('match', $c->checks->faceMatch('AAA', 'BBB')['verdict']);

        $r = array_map(fn ($r) => $r->getMethod() . ' ' . $r->getUri()->getPath(), $m->requests);
        $this->assertSame(['GET /v1/sessions/tst_9', 'PATCH /v1/sessions/tst_9', 'DELETE /v1/sessions/tst_9', 'GET /v1/workflows', 'POST /v1/sanctions',
            'POST /v1/business', 'POST /v1/aml/screen', 'POST /v1/age/barcode', 'POST /v1/passport/mrz', 'POST /v1/face-match'], $r);
        $this->assertSame('', $m->requests[0]->getHeaderLine('Idempotency-Key'));
        $this->assertSame('application/octet-stream', $m->requests[7]->getHeaderLine('Content-Type'));
        $this->assertSame("\xff\xd8jpeg", (string) $m->requests[7]->getBody());
        $fm = $m->requests[9];
        $this->assertStringStartsWith('multipart/form-data; boundary=', $fm->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('name="a"; filename="a.jpg"', (string) $fm->getBody());
        $this->assertStringContainsString("BBB\r\n", (string) $fm->getBody());
        $this->assertSame('{"status":"approved","note":"ok"}', (string) $m->requests[1]->getBody());
    }

    public function testRequiresKey(): void
    {
        $this->expectException(Exception\RegalIDException::class);
        new RegalID('');
    }
}
