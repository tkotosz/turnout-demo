<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignIn\Data;

use Tkotosz\NoThrow\NoThrow;

/** A sign-in as sent: a name and a password. */
final readonly class SignInForm
{
    /**
     * @param non-empty-string $name
     * @param non-empty-string $password
     */
    #[NoThrow]
    public function __construct(public string $name, public string $password)
    {
    }
}
