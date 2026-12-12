<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use Tkotosz\NoThrow\NoThrow;

/** A user: an id, a name, unique, and an email address, unique too. */
final readonly class User
{
    #[NoThrow]
    public function __construct(public UserId $id, public UserName $name, public EmailAddress $email)
    {
    }
}
