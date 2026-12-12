<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers\ReadModel;

use Tkotosz\NoThrow\NoThrow;

/** A user as a listing shows them: a name and an email address. */
final readonly class ListedUser
{
    #[NoThrow]
    public function __construct(public string $name, public string $email)
    {
    }
}
