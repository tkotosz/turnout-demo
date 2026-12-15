<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Architecture;

use Behat\Config\Config;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Turnout\Demo\Presentation\Cli\Cli;
use Turnout\Demo\Presentation\Cli\Database\MigrateCommand;
use Turnout\Demo\Presentation\Cli\Database\SeedCommand;
use Turnout\Demo\Presentation\Http\Api;

use function Safe\glob;
use function Safe\preg_replace;

/**
 * The project's conventions, checked: which files a use case, an endpoint and a command have, and
 * where each is named. Nothing is found by scanning when the application runs (`Api` and `Cli` list
 * their classes by hand, `behat.php` its contexts), so a file written and not named is easy to
 * miss; these tests name it. Each failure says the file to add or the line to write. The project
 * owns them: a project that drops a convention deletes its test.
 */
final class ConventionsTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../..';

    /**
     * The endpoints and commands with no port test, each with the reason: a port test checks the
     * translation to a use case, and these run none.
     */
    private const array WITHOUT_PORT_TEST = [
        MigrateCommand::class => 'runs the migrations, no use case: tested end to end (ConsoleTest)',
        SeedCommand::class => 'adds the sample users, no use case: tested end to end (ConsoleTest)',
    ];

    public function testEveryUseCaseHasItsFeature(): void
    {
        $missing = [];
        foreach (self::useCases() as $useCase) {
            $feature = 'features/' . self::snakeCase($useCase) . '.feature';
            if (!is_file(self::ROOT . '/' . $feature)) {
                $missing[] = "the use case {$useCase} has no feature: add {$feature}, its scenarios";
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryUseCaseHasItsContext(): void
    {
        $missing = [];
        foreach (self::useCases() as $useCase) {
            $context = "tests/Application/{$useCase}Context.php";
            if (!is_file(self::ROOT . '/' . $context)) {
                $missing[] = "the use case {$useCase} has no context: add {$context}, the steps of its feature";
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryContextIsListedInBehat(): void
    {
        $listed = self::contextsInBehat();
        $missing = [];
        foreach (self::files('tests/Application', 'Context.php') as $file) {
            $context = self::classOf($file);
            if (!in_array($context, $listed, true)) {
                $missing[] = "{$file} is not run: add " . self::shortName($context) . '::class to withContexts(...)'
                    . ' in behat.php';
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryEndpointIsNamedInApi(): void
    {
        $named = new Api()->pipeline()->unresolved();
        $missing = [];
        foreach (self::files('src/Presentation/Http', 'Endpoint.php') as $file) {
            $endpoint = self::classOf($file);
            if (!in_array($endpoint, $named, true)) {
                $missing[] = "{$file} answers no request: add " . self::shortName($endpoint) . '::class to'
                    . ' Pipeline::choose(...) in src/Presentation/Http/Api.php';
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryCommandIsListedInCli(): void
    {
        $listed = new Cli()->commands();
        $missing = [];
        foreach (self::files('src/Presentation/Cli', 'Command.php') as $file) {
            $command = self::classOf($file);
            if (!in_array($command, $listed, true)) {
                $missing[] = "{$file} is not a command yet: add " . self::shortName($command) . '::class to'
                    . ' commands() in src/Presentation/Cli/Cli.php';
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryEndpointHasAPortTest(): void
    {
        self::assertSame([], self::withoutPortTest('src/Presentation/Http', 'Endpoint.php', 'tests/Ports/Http'));
    }

    public function testEveryCommandHasAPortTest(): void
    {
        self::assertSame([], self::withoutPortTest('src/Presentation/Cli', 'Command.php', 'tests/Ports/Cli'));
    }

    /**
     * The classes ending in `$suffix` under `$folder` with no `<Class>Test.php` in `$tests`, but for
     * those listed in WITHOUT_PORT_TEST.
     *
     * @return list<string>
     */
    private static function withoutPortTest(string $folder, string $suffix, string $tests): array
    {
        $missing = [];
        foreach (self::files($folder, $suffix) as $file) {
            $class = self::classOf($file);
            $test = $tests . '/' . self::shortName($class) . 'Test.php';
            if (!is_file(self::ROOT . '/' . $test) && !array_key_exists($class, self::WITHOUT_PORT_TEST)) {
                $missing[] = "{$file} has no port test: add {$test} (or, if it runs no use case, list it in"
                    . ' WITHOUT_PORT_TEST with the reason)';
            }
        }

        return $missing;
    }

    /**
     * The use cases: each folder `src/Application/<UseCase>/` holding `<UseCase>.php`, its pipeline
     * (a folder without one, shared code, is not a use case).
     *
     * @return list<string>
     */
    private static function useCases(): array
    {
        $useCases = [];
        foreach (glob(self::ROOT . '/src/Application/*', GLOB_ONLYDIR) as $folder) {
            $name = basename($folder);
            if (is_file("{$folder}/{$name}.php")) {
                $useCases[] = $name;
            }
        }

        return $useCases;
    }

    /** @return list<string> the contexts of every suite in behat.php */
    private static function contextsInBehat(): array
    {
        $config = require self::ROOT . '/behat.php';
        self::assertInstanceOf(Config::class, $config);

        $contexts = [];
        foreach ($config->toArray() as $profile) {
            self::assertIsArray($profile);
            $suites = $profile['suites'] ?? [];
            self::assertIsArray($suites);
            foreach ($suites as $suite) {
                self::assertIsArray($suite);
                $listed = $suite['contexts'] ?? [];
                self::assertIsArray($listed);
                foreach ($listed as $context) {
                    self::assertIsString($context);
                    $contexts[] = $context;
                }
            }
        }

        return $contexts;
    }

    /**
     * The files under `$folder` (relative to the project, subfolders included) whose name ends in
     * `$suffix`, as paths relative to the project, sorted.
     *
     * @return list<string>
     */
    private static function files(string $folder, string $suffix): array
    {
        $files = [];
        $found = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::ROOT . '/' . $folder, RecursiveDirectoryIterator::SKIP_DOTS),
        );
        foreach ($found as $file) {
            self::assertInstanceOf(SplFileInfo::class, $file);
            if (str_ends_with($file->getFilename(), $suffix)) {
                $files[] = $folder . substr($file->getPathname(), strlen(self::ROOT . '/' . $folder));
            }
        }
        sort($files);

        return $files;
    }

    /**
     * The class a file holds, by composer.json's autoloading: `src/` is `Turnout\Demo\`, `tests/`
     * `Turnout\Demo\Tests\`.
     */
    private static function classOf(string $file): string
    {
        $class = str_starts_with($file, 'tests/')
            ? 'Turnout\\Demo\\Tests\\' . substr($file, strlen('tests/'))
            : 'Turnout\\Demo\\' . substr($file, strlen('src/'));

        return str_replace('/', '\\', substr($class, 0, -strlen('.php')));
    }

    private static function shortName(string $class): string
    {
        $separator = strrpos($class, '\\');

        return $separator === false ? $class : substr($class, $separator + 1);
    }

    /** `SignUp` as `sign_up`: a feature's file name. */
    private static function snakeCase(string $name): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
    }
}
