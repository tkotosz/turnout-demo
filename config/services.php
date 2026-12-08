<?php

declare(strict_types=1);

use Turnout\Application;
use Turnout\Demo\Api;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

// What the container can't build from a constructor alone: anything else is built by giving
// each constructor parameter what its type names.
return [
    // the application the kernel runs
    Application::class => Api::class,

    // the users, kept in memory: every request starts again from ada and alan
    Users::class => static fn (): Users => new Users([new User('ada', 'ada@example.com'), new User('alan', 'alan@example.org')]),

    // every request's run kept, values included (the demo's data is made up), in var/traces or
    // the folder TURNOUT_TRACES names, to replay in the viewer (vendor/bin/turnout view)
    Traces::class => static fn (): Traces => new Traces(getenv('TURNOUT_TRACES') ?: dirname(__DIR__) . '/var/traces', Keep::Every, values: true, root: dirname(__DIR__)),
];
