<?php

declare(strict_types=1);

namespace RegalID\Exception;

/** HTTP 403: the organization is suspended or the feature is not available. */
class PermissionException extends ApiException
{
}
