<?php

declare(strict_types=1);

// The front controller: every request, read from PHP's globals, answered by the application.
//   php -S 127.0.0.1:8080 -t public
// The users are kept in memory: every request starts again from ada and alan.
// Every request's run is kept in var/traces (or the folder TURNOUT_TRACES names), labeled with its
// route, values included (the demo's data is made up; an application keeps values only when it
// may), with the pipeline's document beside them: the viewer started on the folder replays them.

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Demo\Web\Web;
use Turnout\Http\Emitter;
use Turnout\Http\Handler;
use Turnout\Http\Respond;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

require __DIR__ . '/../vendor/autoload.php';

$factory = new Psr17Factory();
$request = new ServerRequestCreator($factory, $factory, $factory, $factory)->fromGlobals();
$users = new Users(['ada' => new User('ada', 'ada@example.com'), 'alan' => new User('alan', 'alan@example.org')]);
$traces = new Traces(getenv('TURNOUT_TRACES') ?: __DIR__ . '/../var/traces', Keep::Every, values: true);

Emitter::emit(new Handler(Web::pipeline($users, new Respond($factory, $factory)), traces: $traces)->handle($request));
