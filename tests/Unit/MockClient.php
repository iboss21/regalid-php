<?php

declare(strict_types=1);

namespace RegalID\Tests\Unit;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** PSR-18 client that replays queued responses (or throwables) and records requests. */
final class MockClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];
    /** @var list<ResponseInterface|\Throwable|callable> */
    private array $queue;

    public function __construct(ResponseInterface|\Throwable|callable ...$queue)
    {
        $this->queue = $queue;
    }

    public static function json(int $status, mixed $body, array $headers = []): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'] + $headers, json_encode($body));
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $next = array_shift($this->queue) ?? throw new \LogicException('No response queued');
        if (is_callable($next) && !$next instanceof ResponseInterface) {
            $next = $next($request);
        }
        if ($next instanceof \Throwable) {
            throw $next;
        }
        return $next;
    }
}
