<?php

declare(strict_types=1);

namespace RegalID\Exception;

/** A webhook failed verification. $reason: malformed_header, timestamp_out_of_tolerance or signature_mismatch. */
class SignatureVerificationException extends RegalIDException
{
    public const MALFORMED_HEADER = 'malformed_header';
    public const TIMESTAMP_OUT_OF_TOLERANCE = 'timestamp_out_of_tolerance';
    public const SIGNATURE_MISMATCH = 'signature_mismatch';

    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
