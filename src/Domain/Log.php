<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use RuntimeException;

/** Where the application writes what happened. It can be down, as a real one can: that throws. */
interface Log
{
    /** @throws RuntimeException the log is down */
    public function write(string $line): void;
}
