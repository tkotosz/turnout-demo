<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use Tkotosz\NoThrow\NoThrow;

/** A user: a name, unique, and an email address, unique too. */
final readonly class User
{
    #[NoThrow]
    public function __construct(public string $name, public string $email)
    {
    }
}
