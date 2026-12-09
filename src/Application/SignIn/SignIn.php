<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignIn;

use Turnout\Demo\Application\SignIn\Component\CheckCredentials;
use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Domain\User;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A user signs in: their name and password checked. How the sign-in is kept is the caller's. */
final readonly class SignIn
{
    /** @return Pipeline<NameAndPassword, User, WrongCredentials|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(NameAndPassword::class, 'Sign in')
            ->pipe(CheckCredentials::class);
    }
}
