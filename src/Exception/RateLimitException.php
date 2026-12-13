<?php

declare(strict_types=1);

namespace RegalID\Exception;

/** HTTP 429: over the per-minute limit; see $retryAfter. */
class RateLimitException extends ApiException
{
}
