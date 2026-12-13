<?php

declare(strict_types=1);

namespace RegalID\Exception;

/** HTTP 401: missing, unknown or revoked API key. */
class AuthenticationException extends ApiException
{
}
