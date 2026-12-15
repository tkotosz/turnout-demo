<?php

declare(strict_types=1);

// A few requests answered by the application, each run kept as the front controller keeps it:
// labeled with its route, values included (the demo's data is made up; secrets are masked, and an
// application keeps values only when it may), with the pipeline's document beside the runs; and
// a few console commands, kept the same way, labeled with the command. Then start the viewer on
// the folder (see the viewer's README) to see the application and the commands, and replay the
// runs.
//   php write.php [folder]          var/traces by default

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Input\StringInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Turnout\Console\NoInput;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Demo\Presentation\Cli\Database\AddSampleUsers;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\Sessions;
use Turnout\Kernel;
use Turnout\Pipeline\Observer;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

use function Safe\json_decode;
use function Safe\preg_replace;

require __DIR__ . '/vendor/autoload.php';

$folder = $argv[1] ?? __DIR__ . '/var/traces';
$factory = new Psr17Factory();
$traces = new Traces($folder, Keep::Every, values: true, root: __DIR__);

$form = static fn (string $path, array $fields): ServerRequestInterface => $factory->createServerRequest('POST', $path)
    ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
    ->withParsedBody($fields);
$json = static fn (string $path, mixed $data): ServerRequestInterface => $factory->createServerRequest('POST', $path)
    ->withHeader('Content-Type', 'application/json')
    ->withBody($factory->createStream(json_encode($data, JSON_THROW_ON_ERROR)));
$token = 'Bearer demo-token-alan';

// a database in memory, its tables made and the sample users added (ada and alan): the demo's
// own var/demo.sqlite is never touched
$pdo = Database::open(':memory:');
new Migrations($pdo, __DIR__ . '/migrations')->run();
new AddSampleUsers(new SqliteUsers($pdo), new SqlitePasswords($pdo))(new NoInput());
$password = ['password' => 'correct horse', 'confirmPassword' => 'correct horse', 'terms' => 'yes'];

// the project as config/services.php has it, on that database, the runs kept in the folder
// given (no spans written), sessions in memory; the log down, so a conflict is answered without it
$kernel = Kernel::boot(__DIR__, [
    Traces::class => $traces,
    Observer::class => null,
    PDO::class => $pdo,
    Log::class => new InMemoryLog(working: false),
    Sessions::class => new InMemorySessions(),
]);

$signIn = $kernel->handle($form('/session', ['name' => 'ada', 'password' => 'analytical engine']));
$session = explode(';', $signIn->getHeaderLine('Set-Cookie'))[0];
echo "POST /session: {$signIn->getStatusCode()} {$signIn->getBody()}\n";

$send = static function (ServerRequestInterface $request) use ($kernel): ResponseInterface {
    $response = $kernel->handle($request);
    echo $request->getMethod(), ' ', $request->getUri(), ': ',
        $response->getStatusCode(), ' ', $response->getBody(), "\n";

    return $response;
};

foreach (
    [
        $form('/users', ['name' => 'grace', 'email' => 'grace@example.com', ...$password]),
        $form('/users', ['name' => 'ada2', 'email' => 'ada@example.com', ...$password]),
        $form('/users', ['name' => 'x', 'email' => 'nope']),
        $json('/users', [
            'name' => 'linus',
            'email' => 'linus@example.com',
            'password' => 'short',
            'confirmPassword' => 'short',
            'terms' => 'yes',
        ]),
        $json('/users/import', [
            'rows' => [['name' => 'linus', 'email' => 'linus@example.com'], ['name' => 'y', 'email' => 'nope']],
        ])->withHeader('Authorization', $token),
        $json('/users/import', ['rows' => 'linus'])->withHeader('Authorization', $token),
        $json('/users/import', ['rows' => []]),
    ] as $request
) {
    $send($request);
}

// a deletion asked about (428, the users that match and their token), then confirmed by sending
// back the token it gave (200)
$asked = json_decode((string) $send(
    $json('/users/delete-matching', ['prefix' => 'gr'])->withHeader('Authorization', $token),
)->getBody(), true);
$confirm = is_array($asked) && is_string($asked['confirm'] ?? null) ? $asked['confirm'] : '';
$send($json('/users/delete-matching', ['prefix' => 'gr', 'confirm' => $confirm])->withHeader('Authorization', $token));

foreach (
    [
        $factory->createServerRequest('GET', '/users'),
        $factory->createServerRequest('GET', '/users')->withHeader('Accept', 'text/csv'),
        $factory->createServerRequest('GET', '/users/bob'),
        $factory->createServerRequest('GET', '/compare/ada/alan'),
        $factory->createServerRequest('DELETE', '/users/alan')->withHeader('Cookie', $session),
        $factory->createServerRequest('DELETE', '/session')->withHeader('Cookie', $session),
        $factory->createServerRequest('GET', '/nowhere'),
    ] as $request
) {
    $send($request);
}

// the user store down: saving a user throws, the exception becomes a BrokenPipe, answered with a 500
$down = Kernel::boot(__DIR__, [
    Traces::class => $traces,
    Observer::class => null,
    PDO::class => $pdo,
    Users::class => new InMemoryUsers(up: false),
]);
$request = $form('/users', ['name' => 'linus', 'email' => 'linus@example.com', ...$password]);
$response = $down->handle($request);
echo $request->getMethod(), ' ', $request->getUri(), ' (store down): ',
    $response->getStatusCode(), ' ', $response->getBody(), "\n";

// console commands, on the project as its services have it: a user signed up, and every problem
$console = new Application();
$console->setAutoExit(false);
$console->addCommands(
    Kernel::boot(__DIR__, [Traces::class => $traces, Observer::class => null, PDO::class => $pdo])->commands(),
);
// and users deleted, confirmed by --yes: the question and its answer kept, and the progress
$commands = [
    "users:sign-up grace grace@example.com 'correct horse' --terms",
    "users:sign-up x nope ''",
    'users:delete-matching a --yes --no-interaction',
];
foreach ($commands as $typed) {
    $code = $console->run(new StringInput($typed), $output = new BufferedOutput());
    echo "$typed: exit $code ", trim(preg_replace('/\s+/', ' ', $output->fetch())), "\n";
}
