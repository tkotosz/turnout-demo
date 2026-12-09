<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ImportUsers;

use Symfony\Component\Console\Attribute\Argument;
use Tkotosz\NoThrow\NoThrow;

/** `users:import <file>`, as an object. */
final readonly class ImportUsersInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('A JSON file: {"rows": [{"name": …, "email": …}, …]}')] public string $file,
    ) {
    }
}
