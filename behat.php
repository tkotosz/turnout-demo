<?php

declare(strict_types=1);

use Behat\Config\Config;
use Behat\Config\Profile;
use Behat\Config\Suite;
use Turnout\Demo\Tests\Application\CompareUsersContext;
use Turnout\Demo\Tests\Application\DeleteMatchingUsersContext;
use Turnout\Demo\Tests\Application\DeleteUserContext;
use Turnout\Demo\Tests\Application\ExampleContext;
use Turnout\Demo\Tests\Application\GetUserContext;
use Turnout\Demo\Tests\Application\ImportUsersContext;
use Turnout\Demo\Tests\Application\ListUsersContext;
use Turnout\Demo\Tests\Application\SignInContext;
use Turnout\Demo\Tests\Application\SignUpContext;
use Turnout\Demo\Tests\Application\UsersContext;
use Turnout\Demo\Tests\TestContainer;

// The application tests: the scenarios of features/ (one feature per use case), in the people's
// words, run through the use cases on the application's own container with the in-memory adapters
// (TestContainer, made anew for each scenario). Behat gives each context, and each step, the
// services they name by type (`autowire`). Every context is listed here: the shared ones first
// (ExampleContext labels the example runs, TURNOUT_EXAMPLES=1 vendor/bin/behat), then one per use
// case. The ways in are tested with PHPUnit (tests/Ports/).
return new Config()->withProfile(
    new Profile('default')->withSuite(
        new Suite('application', [
            'services' => TestContainer::class . '::create',
            'autowire' => true,
        ])->withContexts(
            ExampleContext::class,
            UsersContext::class,
            SignUpContext::class,
            SignInContext::class,
            DeleteUserContext::class,
            GetUserContext::class,
            ListUsersContext::class,
            CompareUsersContext::class,
            ImportUsersContext::class,
            DeleteMatchingUsersContext::class,
        ),
    ),
);
