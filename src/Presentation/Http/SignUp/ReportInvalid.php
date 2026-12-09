<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\SignUp;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\SignUp\Error\Problem;
use Turnout\Http\Respond;
use Turnout\Pipeline\Invalid;

/** 422: every problem of a sign-up at once, by field. */
final readonly class ReportInvalid
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    /** @param Invalid<Problem> $invalid every problem by the field's name */
    public function __invoke(Invalid $invalid): ResponseInterface
    {
        $errors = array_map(static fn (Problem $problem): string => $problem->what, $invalid->errors);

        return $this->respond->problem(422, 'Invalid sign-up', extensions: ['errors' => $errors]);
    }
}
