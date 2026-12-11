<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

/**
 * What the last use case of a scenario gave: its value or its domain error. The `When` that runs
 * a use case keeps its result here, and any `Then` checks it from here, whichever context it is
 * in. Contexts ask for it by type; Behat makes the container anew for each scenario, so each
 * scenario starts with a new one.
 */
final class LastResult
{
    /** the value or domain error the last use case gave; null before any use case ran */
    public mixed $value = null;
}
