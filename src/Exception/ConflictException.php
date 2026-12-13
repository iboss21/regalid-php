<?php

declare(strict_types=1);

namespace RegalID\Exception;

/** HTTP 409: the Idempotency-Key is still being processed, or the session cannot change. */
class ConflictException extends ApiException
{
}
