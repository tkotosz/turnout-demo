<?php

declare(strict_types=1);

use Turnout\Application;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\Tokens;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Http\Api;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Http\Auth\FileSessions;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Auth\Sessions;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

// What the container can't build from a constructor alone: the interfaces' adapters, and objects
// made with settings. Anything else is built by giving each constructor parameter what its type
// names.
return [
    // the application the kernel runs
    Application::class => Api::class,

    // the users and their passwords, kept in memory: every request starts again from ada and alan
    Users::class => static fn (): Users => new InMemoryUsers([new User('ada', 'ada@example.com'), new User('alan', 'alan@example.org')]),
    Passwords::class => static fn (): Passwords => new InMemoryPasswords(['ada' => 'analytical engine', 'alan' => 'universal machine']),
    // an API token for scripts (made up: a real one comes from the environment, and is kept hashed)
    Tokens::class => static fn (): Tokens => new FixedTokens(['demo-token-alan' => 'alan']),
    Log::class => InMemoryLog::class,

    // browsers' sessions, kept as files so they last from one request to the next
    Sessions::class => static fn (): Sessions => new FileSessions(getenv('TURNOUT_SESSIONS') ?: dirname(__DIR__) . '/var/sessions'),
    SessionCookie::class => static fn (): SessionCookie => SessionCookie::named('session'),

    // every request's run kept, values included (the demo's data is made up; secrets masked), in
    // var/traces or the folder TURNOUT_TRACES names, to replay in the viewer (vendor/bin/turnout view)
    Traces::class => static fn (): Traces => new Traces(getenv('TURNOUT_TRACES') ?: dirname(__DIR__) . '/var/traces', Keep::Every, values: true, root: dirname(__DIR__)),
];
