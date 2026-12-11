<?php

declare(strict_types=1);

use Behat\Config\Config;
use Behat\Config\Filter\TagFilter;
use Behat\Config\Profile;
use Behat\Config\Suite;
use Turnout\Demo\Tests\Acceptance\ApplicationContext;
use Turnout\Demo\Tests\Acceptance\CliContext;
use Turnout\Demo\Tests\Acceptance\HttpContext;

// The acceptance tests: the scenarios of features/, in business terms, run in a suite for each
// way through the application (see the README's "Acceptance tests").
return new Config()->withProfile(
    new Profile('default')
        // the use cases, given commands, with the adapters in memory
        ->withSuite(
            new Suite('application')
                ->withContexts(ApplicationContext::class)
                ->withFilter(new TagFilter('~@http-only')),
        )
        // the application over HTTP, request by request through the kernel, on SQLite in memory
        ->withSuite(
            new Suite('http')
                ->withContexts(HttpContext::class),
        )
        // the console commands, for the scenarios tagged @cli, on SQLite in memory
        ->withSuite(
            new Suite('cli')
                ->withContexts(CliContext::class)
                ->withFilter(new TagFilter('@cli')),
        ),
);
