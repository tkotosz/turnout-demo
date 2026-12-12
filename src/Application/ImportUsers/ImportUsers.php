<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ImportUsers;

use Turnout\Demo\Application\ImportUsers\Component\CheckRow;
use Turnout\Demo\Application\ImportUsers\Component\NewUserOfRow;
use Turnout\Demo\Application\ImportUsers\Component\RowsOf;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Data\ValidRow;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Application\Shared\Component\NoteConflict;
use Turnout\Demo\Application\Shared\Component\SaveUser;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Invalid;
use Turnout\Pipeline\Pipeline;

/**
 * Users imported in bulk: every row checked, every problem at once (`validateEach`); then each
 * made a user, given an id, and saved (`each`), the first conflict stopping it, noted as a sign-up's is.
 */
final readonly class ImportUsers
{
    /** @return Pipeline<Import, list<User>, Invalid<InvalidField>|UserAlreadyExists|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Import::class, 'Import users')
            ->pipe(RowsOf::class)
            ->pipe(Pipeline::validateEach(Pipeline::for(Row::class, 'Check a row')->pipe(CheckRow::class)))
            ->pipe(Pipeline::each(
                Pipeline::for(ValidRow::class, 'Save a user')->pipe(NewUserOfRow::class)->pipe(SaveUser::class),
            ))
            ->pipeError(NoteConflict::class);
    }
}
