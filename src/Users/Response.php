<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\NoThrow;

/** A response. */
final readonly class Response
{
    #[NoThrow]
    public function __construct(public int $status, public string $body)
    {
    }
}
