<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A user with this name or email address is kept already. Which of the two, and the value taken. */
final readonly class UserAlreadyExists implements DomainError
{
    /** @param 'name'|'email' $field */
    #[NoThrow]
    private function __construct(public string $field, public string $value)
    {
    }

    #[NoThrow]
    public static function name(string $name): self
    {
        return new self('name', $name);
    }

    #[NoThrow]
    public static function email(string $email): self
    {
        return new self('email', $email);
    }
}
