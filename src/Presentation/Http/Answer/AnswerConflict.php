<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\Answer;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Http\Respond;

/** 409: the name or the email address is taken. */
final readonly class AnswerConflict
{
    public function __construct(private Respond $respond)
    {
    }

    public function __invoke(UserAlreadyExists $e): ResponseInterface
    {
        return $this->respond->problem(409, $e->field === 'name' ? 'Name taken' : 'Email taken', "$e->value is taken.");
    }
}
