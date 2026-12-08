<?php

declare(strict_types=1);

// A few requests answered by the application, each run kept as the front controller keeps it:
// labeled with its route, values included (the demo's data is made up; an application keeps
// values only when it may), with the pipeline's document beside the runs. Then start the viewer on
// the folder (see the viewer's README) to see the application and replay the runs.
//   php write.php [folder]          var/traces by default

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Api;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Http\Handler;
use Turnout\Http\Respond;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

require __DIR__ . '/vendor/autoload.php';

$folder = $argv[1] ?? __DIR__ . '/var/traces';
$factory = new Psr17Factory();
$respond = new Respond($factory, $factory);
$traces = new Traces($folder, Keep::Every, values: true);
$form = static fn (string $path, array $fields): ServerRequestInterface => $factory->createServerRequest('POST', $path)->withParsedBody($fields);
$json = static fn (string $path, mixed $data): ServerRequestInterface => $factory->createServerRequest('POST', $path)
    ->withHeader('Content-Type', 'application/json')
    ->withBody($factory->createStream(json_encode($data, JSON_THROW_ON_ERROR)));
$password = ['password' => 'correct horse', 'confirm' => 'correct horse', 'terms' => 'yes'];

// ada and alan known; the log down, so a conflict is answered without it
$users = new Users(['ada' => new User('ada', 'ada@example.com'), 'alan' => new User('alan', 'alan@example.org')]);
$handler = new Handler(Api::pipeline($users, $respond, new Log(working: false)), traces: $traces);
$requests = [
    $form('/users', ['name' => 'grace', 'email' => 'grace@example.com', ...$password]),
    $form('/users', ['name' => 'ada2', 'email' => 'ada@example.com', ...$password]),
    $form('/users', ['name' => 'x', 'email' => 'nope']),
    $json('/users', ['name' => 'linus', 'email' => 'linus@example.com', 'password' => 'short', 'confirm' => 'short', 'terms' => 'yes']),
    $json('/users/import', ['rows' => [['name' => 'linus', 'email' => 'linus@example.com'], ['name' => 'y', 'email' => 'nope']]]),
    $json('/users/import', ['rows' => 'linus']),
    $factory->createServerRequest('GET', '/users'),
    $factory->createServerRequest('GET', '/users/bob'),
    $factory->createServerRequest('GET', '/compare/ada/alan'),
    $factory->createServerRequest('GET', '/nowhere'),
];
foreach ($requests as $request) {
    $response = $handler->handle($request);
    echo $request->getMethod(), ' ', $request->getUri(), ': ', $response->getStatusCode(), ' ', $response->getBody(), "\n";
}

// the user store down: saving a user throws, the exception becomes a BrokenPipe, answered with a 500
$down = new Handler(Api::pipeline(new Users(up: false), $respond), traces: $traces);
$request = $form('/users', ['name' => 'linus', 'email' => 'linus@example.com', ...$password]);
$response = $down->handle($request);
echo $request->getMethod(), ' ', $request->getUri(), ' (store down): ', $response->getStatusCode(), ' ', $response->getBody(), "\n";
