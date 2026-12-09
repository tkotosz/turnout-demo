<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteUser\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The account to delete is someone else's. */
final readonly class NotYourAccount implements DomainError
{
    #[NoThrow]
    public function __construct(public string $name)
    {
    }
}
