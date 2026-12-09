<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\Answer;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Http\Respond;

/** 409: the email address is taken. */
final readonly class AnswerConflict
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    public function __invoke(UserAlreadyExists $e): ResponseInterface
    {
        return $this->respond->problem(409, 'Email taken', "$e->email is taken.");
    }
}
