<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\CompareUsers\ReadModel;

use Tkotosz\NoThrow\NoThrow;

/** A user as a comparison needs them: a name, and the domain of their email address (`example.com`). */
final readonly class ComparedUser
{
    #[NoThrow]
    public function __construct(public string $name, public string $domain)
    {
    }
}
