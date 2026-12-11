<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\EndToEnd;

use PHPUnit\Framework\TestCase;
use Webmozart\Assert\Assert;
use Turnout\Demo\Tests\Documents;

use function Safe\exec;
use function Safe\file_get_contents;
use function Safe\glob;
use function Safe\rmdir;
use function Safe\unlink;

/** What `write.php` writes: the application's and two console commands' pipelines and runs, each a document its schema accepts. */
final class WriteTest extends TestCase
{
    public function testWritePhpWritesDocumentsTheirSchemasAccept(): void
    {
        $folder = sys_get_temp_dir() . '/turnout-demo-' . bin2hex(random_bytes(4));
        exec(sprintf(
            '%s %s %s 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg(dirname(__DIR__, 2) . '/write.php'),
            escapeshellarg($folder),
        ), $output, $code);
        try {
            Assert::isList($output);
            Assert::allString($output); // exec's out-parameter, typed by what it holds
            self::assertSame(0, $code, implode("\n", $output));
            $pipelines = glob("$folder/_pipelines/*.json");
            $traces = glob("$folder/users-api/*.json");
            $commands = glob("$folder/sign-up-command/*.json");
            $deletions = glob("$folder/delete-matching-users-command/*.json");
            self::assertCount(
                3,
                $pipelines,
                'Users API, Sign up command and Delete matching users command, each in one version',
            );
            self::assertNotSame([], $traces);
            self::assertCount(2, $commands, 'a user signed up, and every problem');
            self::assertCount(1, $deletions, 'users deleted, confirmed by --yes');
            self::assertStringContainsString(
                '"event": "asked"',
                file_get_contents($deletions[0]),
                'the question and its answer kept',
            );
            foreach ([...$pipelines, ...$traces, ...$commands, ...$deletions] as $file) {
                Documents::assertValidJson(file_get_contents($file));
            }
        } finally {
            array_map(unlink(...), glob("$folder/*/*.json"));
            array_map(rmdir(...), glob("$folder/*", GLOB_ONLYDIR));
            if (is_dir($folder)) {
                rmdir($folder);
            }
        }
    }
}
