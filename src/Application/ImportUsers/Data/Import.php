<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ImportUsers\Data;

use Tkotosz\NoThrow\NoThrow;

/** An import: its rows (sent as `{"rows": [{"name": …, "email": …}, …]}`). */
final readonly class Import
{
    /** @param list<Row> $rows */
    #[NoThrow]
    public function __construct(public array $rows)
    {
    }
}
