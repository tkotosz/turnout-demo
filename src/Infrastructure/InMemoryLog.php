<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use RuntimeException;
use Turnout\Demo\Domain\Log;

/** A log kept in memory, for the demo and tests; down when told to be, to show what a failing log does. */
final class InMemoryLog implements Log
{
    /** @var list<string> */
    public array $lines = [];

    public function __construct(private readonly bool $working = true)
    {
    }

    public function write(string $line): void
    {
        if (!$this->working) {
            throw new RuntimeException('the log is unavailable');
        }
        $this->lines[] = $line;
    }
}
