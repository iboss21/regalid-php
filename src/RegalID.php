<?php

declare(strict_types=1);

namespace RegalID;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RegalID\Exception\ApiException;
use RegalID\Exception\ConnectionException;
use RegalID\Exception\RegalIDException;

/**
 * Regal ID API client.
 *
 *   $rid = new \RegalID\RegalID(getenv('REGALID_SECRET_KEY'));
 *   $session = $rid->sessions->create(['reference' => 'user_42', 'return_url' => 'https://example.com/done']);
 *
 * Options: base_url, http_client (PSR-18), request_factory and stream_factory (PSR-17), max_retries (2),
 * timeout (60 s, applied to the default Guzzle client; set it on your own client otherwise).
 */
final class RegalID
{
    public const VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://regalid.com';

    public readonly Service\Sessions $sessions;
    public readonly Service\Workflows $workflows;
    public readonly Service\Sanctions $sanctions;
    public readonly Service\Business $business;
    public readonly Service\Checks $checks;
    public readonly Service\Aml $aml;
    public readonly Service\Webhooks $webhooks;

    private string $baseUrl;
    private ClientInterface $http;
    private RequestFactoryInterface $requestFactory;
    private StreamFactoryInterface $streamFactory;
    private int $maxRetries;
    /** @var callable(float): void */
    private $sleep;

    /** @param array{base_url?: string, http_client?: ClientInterface, request_factory?: RequestFactoryInterface, stream_factory?: StreamFactoryInterface, max_retries?: int, timeout?: float, sleep?: callable(float): void} $options */
    public function __construct(private readonly string $apiKey, array $options = [])
    {
        if ($apiKey === '') {
            throw new RegalIDException('An API key is required (rid_test_... or rid_live_...)');
        }
        $this->baseUrl = rtrim($options['base_url'] ?? self::DEFAULT_BASE_URL, '/');
        $this->maxRetries = max(0, (int) ($options['max_retries'] ?? 2));
        $this->sleep = $options['sleep'] ?? static function (float $s): void {
            usleep((int) ($s * 1_000_000));
        };
        $timeout = (float) ($options['timeout'] ?? 60);
        $this->http = $options['http_client'] ?? self::defaultClient($timeout);
        $this->requestFactory = $options['request_factory'] ?? self::factory(RequestFactoryInterface::class);
        $this->streamFactory = $options['stream_factory'] ?? self::factory(StreamFactoryInterface::class);

        $this->sessions = new Service\Sessions($this);
        $this->workflows = new Service\Workflows($this);
        $this->sanctions = new Service\Sanctions($this);
        $this->business = new Service\Business($this);
        $this->checks = new Service\Checks($this);
        $this->aml = new Service\Aml($this);
        $this->webhooks = new Service\Webhooks();
    }

    public static function newIdempotencyKey(): string
    {
        return 'rid-php-' . bin2hex(random_bytes(16));
    }

    private static function defaultClient(float $timeout): ClientInterface
    {
        if (class_exists(\GuzzleHttp\Client::class)) {
            return new \GuzzleHttp\Client(['timeout' => $timeout, 'connect_timeout' => min(10.0, $timeout), 'http_errors' => false]);
        }
        if (class_exists(\Http\Discovery\Psr18ClientDiscovery::class)) {
            return \Http\Discovery\Psr18ClientDiscovery::find();
        }
        throw new RegalIDException('No PSR-18 HTTP client found. Pass one as the http_client option, or install guzzlehttp/guzzle or php-http/discovery.');
    }

    /**
     * @template T of object
     * @param class-string<T> $iface
     * @return T
     */
    private static function factory(string $iface): object
    {
        if (class_exists(\GuzzleHttp\Psr7\HttpFactory::class)) {
            return new \GuzzleHttp\Psr7\HttpFactory();
        }
        if (class_exists(\Http\Discovery\Psr17FactoryDiscovery::class)) {
            return $iface === RequestFactoryInterface::class
                ? \Http\Discovery\Psr17FactoryDiscovery::findRequestFactory()
                : \Http\Discovery\Psr17FactoryDiscovery::findStreamFactory();
        }
        throw new RegalIDException("No PSR-17 factory found for $iface. Pass request_factory and stream_factory, or install guzzlehttp/psr7 or php-http/discovery.");
    }

    /**
     * Sends a request with retries and returns the decoded JSON body.
     *
     * @internal used by the services
     * @param array<string, scalar|null> $query
     * @param array{json?: mixed, body?: string, content_type?: string, idempotency_key?: string} $opts
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, array $query = [], array $opts = []): array
    {
        $url = $this->baseUrl . $path;
        $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }
        $body = null;
        $contentType = null;
        if (array_key_exists('json', $opts)) {
            $body = json_encode($opts['json'] ?? new \stdClass(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $contentType = 'application/json';
        } elseif (isset($opts['body'])) {
            $body = $opts['body'];
            $contentType = $opts['content_type'] ?? 'application/octet-stream';
        }
        $idem = $opts['idempotency_key'] ?? ($method === 'POST' ? self::newIdempotencyKey() : null);

        for ($attempt = 0; ; $attempt++) {
            $req = $this->requestFactory->createRequest($method, $url)
                ->withHeader('Authorization', 'Bearer ' . $this->apiKey)
                ->withHeader('Accept', 'application/json')
                ->withHeader('User-Agent', 'regalid-php/' . self::VERSION . ' PHP/' . PHP_VERSION);
            if ($body !== null) {
                $req = $req->withHeader('Content-Type', $contentType)->withBody($this->streamFactory->createStream($body));
            }
            if ($idem !== null) {
                $req = $req->withHeader('Idempotency-Key', $idem);
            }
            $retryAfter = null;
            try {
                $resp = $this->http->sendRequest($req);
                $status = $resp->getStatusCode();
                $raw = (string) $resp->getBody();
                if ($status < 300) {
                    if ($raw === '') {
                        return [];
                    }
                    $j = json_decode($raw, true);
                    if (!is_array($j)) {
                        throw new RegalIDException('Response is not a JSON object');
                    }
                    return $j;
                }
                $headers = [];
                foreach ($resp->getHeaders() as $k => $v) {
                    $headers[strtolower((string) $k)] = implode(', ', $v);
                }
                $err = ApiException::fromResponse($status, $raw, $headers);
                if (!($status === 409 || $status === 429 || $status >= 500)) {
                    throw $err;
                }
                $retryAfter = $err->retryAfter;
            } catch (ClientExceptionInterface $e) {
                $err = new ConnectionException('Could not reach Regal ID: ' . $e->getMessage(), 0, $e);
            }
            if ($attempt >= $this->maxRetries) {
                throw $err;
            }
            ($this->sleep)($this->backoff($attempt, $retryAfter));
        }
    }

    private function backoff(int $attempt, ?string $retryAfter): float
    {
        if ($retryAfter !== null && is_numeric($retryAfter) && (float) $retryAfter >= 0) {
            return min((float) $retryAfter, 60.0);
        }
        if ($retryAfter !== null && ($ts = strtotime($retryAfter)) !== false) {
            $d = $ts - time();
            if ($d > 0 && $d < 60) {
                return (float) $d;
            }
        }
        $base = min(8.0, 0.5 * (2 ** $attempt));
        return $base / 2 + (mt_rand() / mt_getrandmax()) * ($base / 2);
    }
}
