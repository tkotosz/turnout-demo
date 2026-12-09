<?php

declare(strict_types=1);

use Turnout\Application;
use Turnout\Console\Commands;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\Tokens;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Presentation\Cli\Cli;
use Turnout\Demo\Presentation\Http\Api;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Http\Auth\FileSessions;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Auth\Sessions;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

// What autowiring can't handle: an alias for each interface, and factories for objects made with
// settings. Every other class is created from its constructor.
return [
    // the application the kernel runs, and the console commands vendor/bin/turnout lists
    Application::class => Api::class,
    Commands::class => Cli::class,

    // the users and their passwords, kept in memory: every request (and every command) starts
    // again from ada and alan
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
