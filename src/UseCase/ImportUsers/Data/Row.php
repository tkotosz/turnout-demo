<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\ImportUsers\Data;

use Tkotosz\NoThrow\NoThrow;

/** One record of an import, as sent, not checked yet: a field not sent is empty. */
final readonly class Row
{
    #[NoThrow]
    public function __construct(public string $name = '', public string $email = '')
    {
    }
}
