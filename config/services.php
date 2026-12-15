<?php

declare(strict_types=1);

use OpenTelemetry\SDK\Common\Export\Stream\StreamTransportFactory;
use OpenTelemetry\SDK\Trace\SpanExporter\ConsoleSpanExporter;
use OpenTelemetry\SDK\Trace\SpanProcessor\BatchSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use Tkotosz\Container\Container;
use Turnout\Application;
use Turnout\Console\Commands;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUsers;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfiles;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUsers;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\Tokens;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqliteComparedUsers;
use Turnout\Demo\Infrastructure\Sqlite\SqliteListedUsers;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUserProfiles;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Demo\Presentation\Cli\Cli;
use Turnout\Demo\Presentation\Cli\Database\AddSampleUsers;
use Turnout\Demo\Presentation\Http\Api;
use Turnout\Environment;
use Turnout\Http\Auth\FileSessions;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Auth\Sessions;
use Turnout\OpenTelemetry\Spans;
use Turnout\Pipeline\Observer;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

// What autowiring can't handle: an alias for each interface, and factories for objects made with
// settings. Every other class is created from its constructor.
return [
    // the application the kernel runs, and the console commands vendor/bin/turnout lists
    Application::class => Api::class,
    Commands::class => Cli::class,

    // the database: SQLite, in the file DATABASE_PATH names (.env: var/demo.sqlite), its tables
    // made by vendor/bin/turnout db:migrate, the sample users added by db:seed
    PDO::class => static function (Container $c): PDO {
        $path = $c->get(Environment::class)->variable('DATABASE_PATH') ?? 'var/demo.sqlite';

        return Database::open(
            $path === ':memory:' || str_starts_with($path, '/') ? $path : dirname(__DIR__) . "/$path",
        );
    },
    Migrations::class => static fn (Container $c): Migrations => new Migrations(
        $c->get(PDO::class),
        dirname(__DIR__) . '/migrations',
    ),
    Users::class => SqliteUsers::class,
    Passwords::class => SqlitePasswords::class,
    // the read models of the use cases that only read, from the same tables
    ListedUsers::class => SqliteListedUsers::class,
    UserProfiles::class => SqliteUserProfiles::class,
    ComparedUsers::class => SqliteComparedUsers::class,

    // alan's API token, for scripts (made up: a real one comes from the environment, kept hashed)
    Tokens::class => static fn (): Tokens => new FixedTokens(['demo-token-alan' => AddSampleUsers::ALAN]),
    Log::class => InMemoryLog::class,

    // browsers' sessions, kept as files so they last from one request to the next
    Sessions::class => static fn (): Sessions => new FileSessions(
        getenv('TURNOUT_SESSIONS') ?: dirname(__DIR__) . '/var/sessions',
    ),
    SessionCookie::class => static fn (): SessionCookie => SessionCookie::named('session'),

    // every request's run kept, values included (the demo's data is made up; secrets masked), in
    // var/traces or the folder TURNOUT_TRACES names, to replay in the viewer (vendor/bin/turnout view)
    Traces::class => static fn (): Traces => new Traces(
        getenv('TURNOUT_TRACES') ?: dirname(__DIR__) . '/var/traces',
        Keep::Every,
        values: true,
        root: dirname(__DIR__),
    ),

    // the runs as OpenTelemetry spans (tkotosz/turnout-opentelemetry): one for every run and each of
    // its stages, written as JSON on the error output, where `turnout serve` and the commands show
    // them. For development: the SDK is one of the demo's development packages, so without them
    // (composer install --no-dev) there are no spans; the tests leave them out. An application
    // sends them to its monitoring instead, its provider made from the OTEL_* variables (see
    // turnout-opentelemetry's docs, "Setting it up")
    ...class_exists(TracerProvider::class) ? [
        Observer::class => static function (): Observer {
            $provider = new TracerProvider(BatchSpanProcessor::builder(new ConsoleSpanExporter(
                new StreamTransportFactory()->create('php://stderr', 'application/json'),
            ))->build());
            // written in a batch: when PHP ends, after what the command or the request wrote
            register_shutdown_function($provider->shutdown(...));

            return new Spans($provider->getTracer('turnout-demo'));
        },
    ] : [],
];
