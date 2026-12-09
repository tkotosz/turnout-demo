<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\ImportUsers\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\UseCase\ImportUsers\Data\Import;
use Turnout\Demo\UseCase\ImportUsers\Data\Row;

/** An import's rows, to check one by one. */
final readonly class RowsOf
{
    /** @return list<Row> */
    #[NoThrow]
    public function __invoke(Import $import): array
    {
        return $import->rows;
    }
}
