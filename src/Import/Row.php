<?php

declare(strict_types=1);

namespace Turnout\Demo\Import;

use Turnout\Pipeline\NoThrow;

/** One record of an import, as sent: a field not sent is empty. */
final readonly class Row
{
    #[NoThrow]
    public function __construct(public string $name, public string $email)
    {
    }
}
