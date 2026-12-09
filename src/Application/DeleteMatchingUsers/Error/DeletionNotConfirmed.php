<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteMatchingUsers\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The deletion was not confirmed (answered no, or nobody answered): nothing deleted. Who would have been. */
final readonly class DeletionNotConfirmed implements DomainError
{
    /** @param non-empty-list<string> $names */
    #[NoThrow]
    public function __construct(public array $names)
    {
    }
}
