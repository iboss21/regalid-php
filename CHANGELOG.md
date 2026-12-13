# Changelog

## 0.1.0 — 2026-12-13

First release.

- `RegalID\RegalID` client on any PSR-18 HTTP client (Guzzle used automatically when installed, or php-http/discovery).
- Sessions: `create`, `get`, `list`, `all` (auto-paging generator), `update`, `delete`, `simulate`.
- `workflows->list`, `sanctions->screen`, `business->verify`, `aml->screen`, `checks->ageBarcode / passportMrz / faceMatch`.
- Automatic `Idempotency-Key` on every POST, reused across retries.
- Retries on 409, 429, 5xx and connection errors with exponential backoff and jitter, honouring `Retry-After`.
- Typed read-only models (`Session`, `CreatedSession`, `SessionList`, `Workflow`) with array access to every raw field.
- Typed exceptions under `RegalID\Exception`.
- `RegalID\Webhook::verify` / `constructEvent`: constant-time HMAC-SHA256 check of `X-RegalID-Signature` with a 300 s timestamp tolerance; passes the shared cross-SDK vectors.
