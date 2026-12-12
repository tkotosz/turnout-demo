<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\GetUser\ReadModel;

use Tkotosz\NoThrow\NoThrow;

/** A user as their profile shows them: a name and an email address. */
final readonly class UserProfile
{
    #[NoThrow]
    public function __construct(public string $name, public string $email)
    {
    }
}
