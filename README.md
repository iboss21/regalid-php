# regalid/regalid-php

Official PHP client for [Regal ID](https://regalid.com) identity verification: create verification sessions, read results, run standalone checks and verify signed webhooks.

- PHP 8.1+, any PSR-18 HTTP client (Guzzle is used automatically when installed)
- MIT licence, version 0.1.0
- Not on Packagist yet. Until it is, install from this repository (see below).

## Install

```bash
composer require regalid/regalid-php guzzlehttp/guzzle
```

Before the Packagist release, add the repository first:

```json
{
  "repositories": [{ "type": "vcs", "url": "https://github.com/iboss21/luckycheck" }]
}
```

(Composer needs `composer.json` at a repository root, so a split repository such as `regalid/regalid-php` is the long-term home; see `sdks/PUBLISHING.md`.)

## Quickstart

### 1. Server: create a session

```php
$rid = new RegalID\RegalID(getenv('REGALID_SECRET_KEY')); // rid_test_... or rid_live_...

$session = $rid->sessions->create([
    'reference'  => 'user_42',                       // your own id, comes back in every webhook
    'return_url' => 'https://example.com/verified',  // https only; ?regal_id=<id> is appended
]);

echo $session->id;  // tst_... in test mode
echo $session->url; // send the person here
```

### 2. Client: open the hosted flow

Redirect to `$session->url`, or open it in a modal on your page with [`@regalid/js`](../js):

```html
<script src="https://regalid.com/sdk.js"></script>
<script>
  RegalID.open({ url: SESSION_URL, onFinished: (r) => console.log(r.id, r.status) });
</script>
```

The client-side result is a hint. Confirm it on the server with the webhook or `sessions->get()`.

### 3. Server: verify the webhook

```php
use RegalID\Webhook;
use RegalID\Exception\SignatureVerificationException;

$payload = file_get_contents('php://input');           // the raw body, not a re-encoded array
$header  = $_SERVER['HTTP_X_REGALID_SIGNATURE'] ?? '';

try {
    $event = Webhook::constructEvent($payload, $header, getenv('REGALID_WEBHOOK_SECRET'));
} catch (SignatureVerificationException $e) {
    http_response_code(400); // $e->reason: malformed_header | timestamp_out_of_tolerance | signature_mismatch
    exit;
}

if ($event['session']?->status === 'approved') {
    // mark $event['session']->reference as verified
}
http_response_code(200);
```

Laravel: `Webhook::constructEvent($request->getContent(), $request->header('X-RegalID-Signature'), $secret)`.

## Reference

| Call | API |
| --- | --- |
| `$rid->sessions->create(array $params = [], ['idempotency_key' => ...])` | `POST /v1/sessions` |
| `$rid->sessions->get($id)` | `GET /v1/sessions/{id}` |
| `$rid->sessions->list(['status' => 'review', 'limit' => 50, 'before' => $id])` | `GET /v1/sessions` |
| `$rid->sessions->all([...])` (generator, every page) | `GET /v1/sessions` |
| `$rid->sessions->update($id, ['status' => 'approved', 'note' => '...'])` | `PATCH /v1/sessions/{id}` |
| `$rid->sessions->delete($id)` | `DELETE /v1/sessions/{id}` |
| `$rid->sessions->simulate($id, 'approved')` (test mode) | `POST /v1/sessions/{id}/simulate` |
| `$rid->workflows->list()` | `GET /v1/workflows` |
| `$rid->sanctions->screen(['name' => ..., 'dob' => 'YYYY-MM-DD', 'country' => ...])` | `POST /v1/sanctions` |
| `$rid->business->verify(['name' => ..., 'country' => 'GB'])` or `['lei' => ...]` | `POST /v1/business` |
| `$rid->aml->screen(['name' => ..., 'birth_date' => ...])` | `POST /v1/aml/screen` |
| `$rid->checks->ageBarcode($jpegBytes)` | `POST /v1/age/barcode` |
| `$rid->checks->passportMrz($jpegBytes)` | `POST /v1/passport/mrz` |
| `$rid->checks->faceMatch($bytesA, $bytesB)` | `POST /v1/face-match` |

Models (`Session`, `CreatedSession`, `SessionList`, `Workflow`) have typed read-only properties and array access to every raw field (`$session['result']`, also fields newer than this SDK).

### Options

```php
new RegalID\RegalID($key, [
    'base_url'        => 'https://id.example.com', // self-hosted engine
    'http_client'     => $psr18Client,             // any PSR-18 client
    'request_factory' => $psr17Factory,
    'stream_factory'  => $psr17Factory,
    'max_retries'     => 2,
    'timeout'         => 60,                       // seconds; applies to the default Guzzle client
]);
```

### Retries and idempotency

Every POST carries an `Idempotency-Key` (random unless you pass `idempotency_key`). The same key is reused on retries, so a retried create never makes two sessions. 409, 429, 5xx and connection errors are retried up to `max_retries` times with exponential backoff and jitter, honouring `Retry-After`.

### Errors

All extend `RegalID\Exception\RegalIDException`. HTTP errors extend `ApiException` (`$e->status`, `$e->getMessage()` = the API's `detail`, `$e->body`, `$e->requestId`, `$e->retryAfter`):

`InvalidRequestException` (400, 422), `AuthenticationException` (401), `InsufficientCreditException` (402), `PermissionException` (403), `NotFoundException` (404), `ConflictException` (409), `RateLimitException` (429), `ApiException` itself for 5xx. `ConnectionException` when no response arrived.

## Examples

See [`examples/`](examples): create a session and redirect, a webhook endpoint, reconcile sessions in review.

## Tests

```bash
composer install
vendor/bin/phpunit --testsuite unit         # mock HTTP client + the shared webhook vectors
REGALID_IT=1 vendor/bin/phpunit --testsuite integration   # against a test engine, see sdks/testing
```
