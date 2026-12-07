<?php

declare(strict_types=1);

// Runs a few requests through the application, keeping every run in var/traces, for the
// viewer to replay, values included: its data is made up. (An application keeps values
// only when it may: traces are files, and values can be personal data.)
//   php record.php [folder]
//   vendor/bin/turnout view --traces var/traces

use Turnout\Demo\Users\App;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\Request;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

require __DIR__ . '/vendor/autoload.php';

$traces = new Traces($argv[1] ?? __DIR__ . '/var/traces', Keep::Every, values: true);
$password = ['password' => 'correct horse', 'confirm' => 'correct horse', 'terms' => 'yes'];
$app = App::pipeline(new Users(['ada' => new User('ada', 'ada@example.com'), 'alan' => new User('alan', 'alan@example.org')]), new Log(working: false));

foreach ([
    new Request('POST', '/users', ['name' => 'grace', 'email' => 'grace@example.com', ...$password]),
    new Request('POST', '/users', ['name' => 'ada2', 'email' => 'ada@example.com', ...$password]),
    new Request('POST', '/users', ['name' => 'x', 'email' => 'nope']),
    new Request('POST', '/users', ['name' => 'grace', 'email' => 'grace@example.com', 'password' => 'short', 'confirm' => 'short', 'terms' => 'yes']),
    new Request('POST', '/users/import', rows: [['name' => 'linus', 'email' => 'linus@example.com'], ['name' => 'y', 'email' => 'nope']]),
    new Request('GET', '/users'),
    new Request('GET', '/users/bob'),
    new Request('GET', '/compare/ada/alan'),
    new Request('GET', '/nowhere'),
] as $request) {
    $response = $traces->run('Users', $app, $request, "$request->method $request->path");
    echo "$request->method $request->path: $response->status $response->body\n";
}

// the user store down: saving a user throws, the exception becomes a BrokenPipe, answered with a 500
$down = App::pipeline(new Users(up: false));
$request = new Request('POST', '/users', ['name' => 'linus', 'email' => 'linus@example.com', ...$password]);
$response = $traces->run('Users', $down, $request, "$request->method $request->path (store down)");
echo "$request->method $request->path (store down): $response->status $response->body\n";
