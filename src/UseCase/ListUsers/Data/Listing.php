<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\ListUsers\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\User;

/** The users listed, and the media type to list them in. */
final readonly class Listing
{
    /** @param list<User> $users */
    #[NoThrow]
    public function __construct(public array $users, public string $type)
    {
    }
}
