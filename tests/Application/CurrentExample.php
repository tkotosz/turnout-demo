<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

/**
 * The scenario running, as the example runs are labeled (`Sign up › A new user signs up`):
 * ExampleContext writes it before each scenario, and the test container's `Traces` reads it when a
 * run ends (tests/services.php). Shared as `LastResult` is: Behat makes the container anew for each
 * scenario, so each scenario has a new one.
 */
final class CurrentExample
{
    /** the feature's and the scenario's titles; null outside a scenario (a port test) */
    public ?string $label = null;
}
