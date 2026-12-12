<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\EndToEnd;

use PHPUnit\Framework\TestCase;
use Turnout\Console\NoInput;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Demo\Presentation\Cli\Database\AddSampleUsers;
use Turnout\Demo\Tests\Documents;
use Turnout\Trace\Traces;

use function Safe\fclose;
use function Safe\file_get_contents;
use function Safe\glob;
use function Safe\mkdir;
use function Safe\preg_match;
use function Safe\proc_close;
use function Safe\rmdir;
use function Safe\stream_socket_get_name;
use function Safe\stream_socket_server;
use function Safe\unlink;

/** The front controller serves the application on PHP's web server: each request a fresh boot, sessions lasting in files between them. */
final class WebTest extends TestCase
{
    private string $folder = '';

    protected function tearDown(): void
    {
        if ($this->folder !== '' && is_dir($this->folder)) {
            array_map(unlink(...), glob("$this->folder/*/*/*.json"));
            array_map(unlink(...), glob("$this->folder/*/*.json"));
            array_map(rmdir(...), glob("$this->folder/*/*", GLOB_ONLYDIR));
            array_map(rmdir(...), glob("$this->folder/*", GLOB_ONLYDIR));
            array_map(unlink(...), glob("$this->folder/*.sqlite*"));
            rmdir($this->folder);
        }
    }

    public function testTheFrontControllerServesItAsAWebApplication(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($socket);
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->folder = sys_get_temp_dir() . '/turnout-demo-web-' . bin2hex(random_bytes(4));
        // a database of its own: made, the sample users added, never the demo's var/demo.sqlite
        mkdir($this->folder);
        $pdo = Database::open("$this->folder/demo.sqlite");
        new Migrations($pdo, dirname(__DIR__, 2) . '/migrations')->run();
        new AddSampleUsers(new SqliteUsers($pdo), new SqlitePasswords($pdo))(new NoInput());
        $env = [
            'TURNOUT_TRACES' => "$this->folder/traces",
            'TURNOUT_SESSIONS' => "$this->folder/sessions",
            'DATABASE_PATH' => "$this->folder/demo.sqlite",
        ] + getenv();
        // the command as a list, run without a shell: Safe's proc_open takes a string only
        $server = \proc_open( // @phpstan-ignore theCodingMachineSafe.function
            [PHP_BINARY, '-S', $address, '-t', dirname(__DIR__, 2) . '/public'],
            [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
            null,
            $env,
        );
        self::assertIsResource($server);
        try {
            $found = self::fetch("http://$address/users/ada");
            // JSON, as a script sends it: the server's parsed body is PHP's empty $_POST, the JSON is read
            $json = self::fetch(
                "http://$address/session",
                'POST',
                ['Content-Type: application/json'],
                '{"name": "ada", "password": "analytical engine"}',
            );
            $jsonOut = self::fetch(
                "http://$address/session",
                'DELETE',
                ['Cookie: ' . explode(';', self::header($json[2], 'Set-Cookie'))[0], "Origin: http://$address"],
            );
            $signedIn = self::fetch(
                "http://$address/session",
                'POST',
                ['Content-Type: application/x-www-form-urlencoded'],
                'name=ada&password=analytical+engine',
            );
            $cookie = 'Cookie: ' . explode(';', self::header($signedIn[2], 'Set-Cookie'))[0];
            $signedOut = self::fetch("http://$address/session", 'DELETE', [$cookie, "Origin: http://$address"]);
            $after = self::fetch("http://$address/session", 'DELETE', [$cookie]);
        } finally {
            proc_terminate($server);
            proc_close($server);
        }

        self::assertSame([200, '{"name":"ada","email":"ada@example.com"}'], [$found[0], $found[1]]);
        self::assertSame([[200, '{"name":"ada"}'], 204], [[$json[0], $json[1]], $jsonOut[0]], 'signed in with JSON');
        self::assertSame([200, '{"name":"ada"}'], [$signedIn[0], $signedIn[1]]);
        self::assertSame(204, $signedOut[0], 'the session lasted from one request to the next, in a file');
        self::assertSame(401, $after[0]);
        self::assertSame([], glob("$this->folder/sessions/*.json"), 'the session ended: its file removed');
        // every request's run kept, labeled with its route, the pipeline's document beside them
        $runs = new Traces("$this->folder/traces")->runs('Users API');
        foreach (glob("$this->folder/traces/*/*.json") as $file) {
            Documents::assertValidJson(file_get_contents($file));
        }
        self::assertSame([
            'DELETE /session',
            'DELETE /session',
            'POST /session',
            'DELETE /session',
            'POST /session',
            'GET /users/{name}',
        ], array_column($runs, 'label'));
        self::assertCount(1, glob("$this->folder/traces/_pipelines/*.json"));
    }

    /**
     * A request; its status, body and headers, once the server answers.
     *
     * @param list<string> $headers
     * @return array{int, string, list<string>}
     */
    private static function fetch(string $url, string $method = 'GET', array $headers = [], string $content = ''): array
    {
        $options = ['http' => [
            'ignore_errors' => true,
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $content,
        ]];
        for ($tries = 0; $tries < 50; $tries++) {
            // false is an answer here: the server is not up yet, so it is tried again
            // @phpstan-ignore theCodingMachineSafe.function
            $body = @\file_get_contents($url, false, stream_context_create($options));
            if ($body !== false) {
                $received = http_get_last_response_headers() ?? [];
                preg_match('/^HTTP\/\S+ (\d+)/', $received[0] ?? '', $status);

                return [(int) ($status[1] ?? 0), $body, $received];
            }
            usleep(100_000);
        }
        self::fail("nothing answered at $url");
    }

    /** @param list<string> $headers */
    private static function header(array $headers, string $name): string
    {
        foreach ($headers as $line) {
            if (stripos($line, "$name:") === 0) {
                return trim(substr($line, strlen($name) + 1));
            }
        }
        self::fail("no $name header");
    }
}
