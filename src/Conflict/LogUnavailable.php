<?php

declare(strict_types=1);

namespace Turnout\Demo\Conflict;

use Turnout\Demo\Users\UserAlreadyExists;
use Turnout\Pipeline\DomainError;
use Tkotosz\NoThrow\NoThrow;

/** The conflict could not be logged: it holds the conflict, so it can still be answered. */
final readonly class LogUnavailable implements DomainError
{
    #[NoThrow]
    public function __construct(public UserAlreadyExists $conflict, public string $why)
    {
    }
}
