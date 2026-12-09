<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\Shared\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\Shared\Error\LogUnavailable;
use Turnout\Demo\Domain\UserAlreadyExists;

/** The conflict could not be logged: it goes on all the same. */
final readonly class ConflictWithoutLog
{
    #[NoThrow]
    public function __invoke(LogUnavailable $e): UserAlreadyExists
    {
        return $e->conflict;
    }
}
