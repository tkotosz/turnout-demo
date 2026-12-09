<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** The domain and the application know no HTTP: they never use a PSR-7 message or the framework's HTTP layer. */
final class LayersTest extends TestCase
{
    public function testNeitherTheDomainNorTheApplicationUsesHttp(): void
    {
        $found = [];
        foreach (['Domain', 'Application'] as $layer) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2) . "/src/$layer", \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                    continue;
                }
                $code = (string) file_get_contents($file->getPathname());
                if (preg_match_all('/^use (Psr\\\\Http\\\\|Turnout\\\\Http\\\\|Turnout\\\\Demo\\\\Presentation\\\\)[^;]+;/m', $code, $uses) > 0) {
                    $found[] = "$layer/" . $file->getFilename() . ': ' . implode(', ', $uses[0]);
                }
            }
        }

        self::assertSame([], $found);
    }
}
