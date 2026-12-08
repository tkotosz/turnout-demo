<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use PHPUnit\Framework\TestCase;

/** What `write.php` writes: the application's pipelines and runs, each a document its schema accepts. */
final class DocumentsTest extends TestCase
{
    public function testWritePhpWritesDocumentsTheirSchemasAccept(): void
    {
        $folder = sys_get_temp_dir() . '/turnout-demo-' . bin2hex(random_bytes(4));
        exec(sprintf('%s %s %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg(dirname(__DIR__) . '/write.php'), escapeshellarg($folder)), $output, $code);
        try {
            self::assertSame(0, $code, implode("\n", $output));
            $pipelines = glob("$folder/pipelines/*.json") ?: [];
            $traces = glob("$folder/traces/*.json") ?: [];
            self::assertCount(2, $pipelines, 'Users and Web');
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
