<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ImportUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The file given is not one an import reads: missing, not JSON, or not rows. */
final readonly class UnreadableFile implements DomainError
{
    /** @param list<string> $problems */
    #[NoThrow]
    public function __construct(public array $problems)
    {
    }
}
