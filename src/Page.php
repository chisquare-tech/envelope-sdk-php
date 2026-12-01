<?php

declare(strict_types=1);

namespace Envelope;

/** One page of a list: pass nextCursor back as 'cursor' for the next; null on the last page. */
final class Page
{
    /** @param list<array<string, mixed>> $data */
    public function __construct(public readonly array $data, public readonly ?string $nextCursor)
    {
    }
}
