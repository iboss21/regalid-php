<?php

declare(strict_types=1);

namespace RegalID\Exception;

/** No response: DNS, TLS, timeout or connection failure (after retries). */
class ConnectionException extends RegalIDException
{
}
