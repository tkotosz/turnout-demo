<?php

declare(strict_types=1);

// The front controller: `php -S 127.0.0.1:8080 -t public`. The users are kept in memory: every
// request starts again from ada and alan. Every request's run is kept in var/traces (or the
// folder TURNOUT_TRACES names), values included (the demo's data is made up), for the viewer.

use Turnout\Demo\Api;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Http\Server;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

require __DIR__ . '/../vendor/autoload.php';

$users = new Users([new User('ada', 'ada@example.com'), new User('alan', 'alan@example.org')]);
$traces = new Traces(getenv('TURNOUT_TRACES') ?: __DIR__ . '/../var/traces', Keep::Every, values: true);

Server::serve(Api::pipeline($users), traces: $traces);
