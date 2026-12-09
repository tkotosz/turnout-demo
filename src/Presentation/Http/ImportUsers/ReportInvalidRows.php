<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\ImportUsers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Http\Respond;
use Turnout\Pipeline\Invalid;

/** 422: every invalid row at once, each by its number (counted from 1). */
final readonly class ReportInvalidRows
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    /** @param Invalid<InvalidField> $invalid every row's problem by its position */
    public function __invoke(Invalid $invalid): ResponseInterface
    {
        $errors = [];
        foreach ($invalid->errors as $position => $error) {
            $errors[] = ['row' => $position + 1, 'field' => $error->field, 'problem' => $error->problem];
        }

        return $this->respond->problem(422, 'Invalid rows', extensions: ['errors' => $errors]);
    }
}
