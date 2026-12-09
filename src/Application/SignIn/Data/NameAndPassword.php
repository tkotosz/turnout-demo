<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignIn\Data;

use Tkotosz\NoThrow\NoThrow;

/** A sign-in: a name and a password. */
final readonly class NameAndPassword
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
