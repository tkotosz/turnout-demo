<?php

declare(strict_types=1);

use Behat\Config\Config;
use Behat\Config\Profile;
use Behat\Config\Suite;
use Turnout\Demo\Tests\Application\ApplicationContext;
use Turnout\Demo\Tests\TestContainer;

// The application tests: the scenarios of features/, in the people's words, run through the use
// cases on the application's own container with the in-memory adapters (TestContainer, made anew
// for each scenario). Behat gives the context, and each step, the services they name by type
// (`autowire`). The ways in are tested with PHPUnit (tests/Ports/).
return new Config()->withProfile(
    new Profile('default')
        ->withSuite(
            new Suite('application', [
                'services' => TestContainer::class . '::create',
                'autowire' => true,
            ])
                ->withContexts(ApplicationContext::class),
        ),
);
