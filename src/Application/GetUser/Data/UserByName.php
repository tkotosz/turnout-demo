<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\GetUser\Data;

use Tkotosz\NoThrow\NoThrow;

/** The name of the user asked for. */
final readonly class UserByName
{
    /** @param non-empty-string $name */
    #[NoThrow]
    public function __construct(public string $name)
    {
    }
}
