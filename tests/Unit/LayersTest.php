<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The layers keep to themselves: the domain and the application know no way in (no HTTP, no
 * console), and each way in (`Presentation/Http`, `Presentation/Cli`) knows nothing of the other.
 */
final class LayersTest extends TestCase
{
    private const string HTTP = 'Psr\\\\Http\\\\|Turnout\\\\Http\\\\|Turnout\\\\Demo\\\\Presentation\\\\Http\\\\';

    private const string CONSOLE = 'Symfony\\\\Component\\\\Console\\\\|Turnout\\\\Console\\\\'
        . '|Turnout\\\\Demo\\\\Presentation\\\\Cli\\\\';

    public function testNeitherTheDomainNorTheApplicationUsesAWayIn(): void
    {
        self::assertSame([], [
            ...self::uses('Domain', self::HTTP . '|' . self::CONSOLE . '|Turnout\\\\Demo\\\\Presentation\\\\'),
            ...self::uses('Application', self::HTTP . '|' . self::CONSOLE . '|Turnout\\\\Demo\\\\Presentation\\\\'),
        ]);
    }

    public function testEachWayInKnowsNothingOfTheOther(): void
    {
        self::assertSame([], [
            ...self::uses('Presentation/Http', self::CONSOLE),
            ...self::uses(
                'Presentation/Cli',
                'Psr\\\\Http\\\\|Turnout\\\\Http\\\\|Turnout\\\\Demo\\\\Presentation\\\\Http\\\\',
            ),
        ]);
    }

    /**
     * The imports of a folder's files matching what is forbidden there.
     *
     * @return list<string>
     */
    private static function uses(string $folder, string $forbidden): array
    {
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            dirname(__DIR__, 2) . "/src/$folder",
            \FilesystemIterator::SKIP_DOTS,
        ));
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $code = (string) file_get_contents($file->getPathname());
            if (preg_match_all("/^use ($forbidden)[^;]+;/m", $code, $uses) > 0) {
                $found[] = "$folder/" . $file->getFilename() . ': ' . implode(', ', $uses[0]);
            }
        }

        return $found;
    }
}
