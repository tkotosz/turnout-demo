<?php

declare(strict_types=1);

// Writes the application as documents a viewer reads: its pipeline (in pipelines/) and a few
// requests run through it (in traces/), values included: its data is made up. (An application
// keeps values only when it may: values can be personal data.)
//   php write.php [folder]          var/turnout by default
// Then start the viewer on the folder (see the viewer's README).

use Nyholm\Psr7\Factory\Psr17Factory;
use Turnout\Demo\Users\App;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\Request;
use Turnout\Demo\Users\Response;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Demo\Web\Web;
use Turnout\Http\Respond;
use Turnout\Pipeline\Export\PipelineExport;
use Turnout\Pipeline\Pipeline;
use Turnout\Pipeline\Trace\Recorder;

require __DIR__ . '/vendor/autoload.php';

$folder = $argv[1] ?? __DIR__ . '/var/turnout';
foreach (["$folder/pipelines", "$folder/traces"] as $made) {
    if (!is_dir($made) && !mkdir($made, 0o777, true) && !is_dir($made)) {
        fwrite(STDERR, "write.php: cannot make $made\n");
        exit(1);
    }
}

/** @param array<string, mixed> $document */
function write(string $file, array $document): void
{
    file_put_contents($file, json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) . "\n");
}

/**
 * Runs a request, and writes its trace to the folder.
 *
 * @param Pipeline<Request, Response, never> $app
 */
function run(Pipeline $app, Request $request, string $label, string $folder): Response
{
    $recorder = new Recorder($app, values: true);
    try {
        $response = $app->run($request, $recorder);
        $trace = $recorder->trace($request, $response, $label);
    } catch (\Throwable $exception) {
        // code that declared it throws nothing, and threw: the run is kept, the exception goes on
        $trace = $recorder->thrown($request, $exception, $label);
        write("$folder/traces/{$trace['id']}.json", $trace);
        throw $exception;
    }
    write("$folder/traces/{$trace['id']}.json", $trace);

    return $response;
}

$password = ['password' => 'correct horse', 'confirm' => 'correct horse', 'terms' => 'yes'];
$app = App::pipeline(new Users(['ada' => new User('ada', 'ada@example.com'), 'alan' => new User('alan', 'alan@example.org')]), new Log(working: false));

// the pipelines, once per version: a trace names the version it ran on. The application, and the
// application on the web (a PSR-7 request read, the application run, its response written)
$factory = new Psr17Factory();
foreach ([$app, Web::pipeline(new Users(), new Respond($factory, $factory))] as $shown) {
    $pipeline = PipelineExport::of($shown->describe());
    write("$folder/pipelines/{$pipeline['name']}-{$pipeline['version']}.json", $pipeline);
}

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
    $response = run($app, $request, "$request->method $request->path", $folder);
    echo "$request->method $request->path: $response->status $response->body\n";
}

// the user store down: saving a user throws, the exception becomes a BrokenPipe, answered with a 500
$down = App::pipeline(new Users(up: false));
$request = new Request('POST', '/users', ['name' => 'linus', 'email' => 'linus@example.com', ...$password]);
$response = run($down, $request, "$request->method $request->path (store down)", $folder);
echo "$request->method $request->path (store down): $response->status $response->body\n";
