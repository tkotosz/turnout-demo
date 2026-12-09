<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\EndToEnd;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Tests\Documents;

/** What `write.php` writes: the application's pipeline and runs, each a document its schema accepts. */
final class WriteTest extends TestCase
{
    public function testWritePhpWritesDocumentsTheirSchemasAccept(): void
    {
        $folder = sys_get_temp_dir() . '/turnout-demo-' . bin2hex(random_bytes(4));
        exec(sprintf('%s %s %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg(dirname(__DIR__, 2) . '/write.php'), escapeshellarg($folder)), $output, $code);
        try {
            self::assertSame(0, $code, implode("\n", $output));
            $pipelines = glob("$folder/_pipelines/*.json") ?: [];
            $traces = glob("$folder/users-api/*.json") ?: [];
            self::assertCount(1, $pipelines, 'Users API, in one version');
            self::assertNotSame([], $traces);
            foreach ([...$pipelines, ...$traces] as $file) {
                Documents::assertValidJson((string) file_get_contents($file));
            }
        } finally {
            array_map(unlink(...), glob("$folder/*/*.json") ?: []);
            array_map(rmdir(...), glob("$folder/*", GLOB_ONLYDIR) ?: []);
            if (is_dir($folder)) {
                rmdir($folder);
            }
        }
    }
}
