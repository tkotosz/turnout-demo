<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\Shared\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Pipeline\DomainError;

/** The conflict could not be logged: it holds the conflict, so it can still be answered. */
final readonly class LogUnavailable implements DomainError
{
    #[NoThrow]
    public function __construct(public UserAlreadyExists $conflict, public string $why)
    {
    }
}
