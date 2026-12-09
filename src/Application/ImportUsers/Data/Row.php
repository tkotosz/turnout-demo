<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ImportUsers\Data;

use Tkotosz\NoThrow\NoThrow;

/** One record of an import, not checked yet: a field not given is empty. */
final readonly class Row
{
    #[NoThrow]
    public function __construct(public string $name = '', public string $email = '')
    {
    }
}
