<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No user of this name is kept. */
final readonly class UserNotFound implements DomainError
{
    #[NoThrow]
    public function __construct(public string $name)
    {
    }
}
