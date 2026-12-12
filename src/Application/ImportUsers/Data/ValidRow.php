<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ImportUsers\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\UserName;

/** A row whose fields passed their checks: a name and an email address, valid, for a user to be made. */
final readonly class ValidRow
{
    #[NoThrow]
    public function __construct(public UserName $name, public EmailAddress $email)
    {
    }
}
