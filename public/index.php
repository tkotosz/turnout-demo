<?php

declare(strict_types=1);

// The front controller: every request, read from PHP's globals, answered by the application.
//   php -S 127.0.0.1:8080 -t public
// The users are kept in memory: every request starts again from ada and alan.

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Demo\Web\Web;
use Turnout\Http\Emitter;
use Turnout\Http\Handler;
use Turnout\Http\Respond;

require __DIR__ . '/../vendor/autoload.php';

$factory = new Psr17Factory();
$request = new ServerRequestCreator($factory, $factory, $factory, $factory)->fromGlobals();
$users = new Users(['ada' => new User('ada', 'ada@example.com'), 'alan' => new User('alan', 'alan@example.org')]);

Emitter::emit(new Handler(Web::pipeline($users, new Respond($factory, $factory)))->handle($request));
