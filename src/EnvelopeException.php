<?php

declare(strict_types=1);

namespace Envelope;

/** Every failed request throws this. */
final class EnvelopeException extends \RuntimeException
{
    /** @param int $status the HTTP status (0 when no answer came) */
    public function __construct(string $message, public readonly int $status, public readonly ?string $errorCode = null, public readonly mixed $body = null, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message, $status);
    }
}
