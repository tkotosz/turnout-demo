<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp;

use Turnout\Demo\Application\Shared\Component\NoteConflict;
use Turnout\Demo\Application\SignUp\Component\CheckConfirmation;
use Turnout\Demo\Application\SignUp\Component\CheckEmail;
use Turnout\Demo\Application\SignUp\Component\CheckName;
use Turnout\Demo\Application\SignUp\Component\CheckPassword;
use Turnout\Demo\Application\SignUp\Component\CheckTerms;
use Turnout\Demo\Application\SignUp\Component\NewAccount;
use Turnout\Demo\Application\SignUp\Component\SaveAccount;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Data\ValidSignUp;
use Turnout\Demo\Application\SignUp\Error\Problem;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Invalid;
use Turnout\Pipeline\Pipeline;

/**
 * A new user signs up: every field checked at once (`validateAll`), the user and their password
 * kept; an email address taken is noted in the log and given back.
 */
final readonly class SignUp
{
    /** @return Pipeline<NewUser, User, Invalid<Problem>|UserAlreadyExists|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(NewUser::class, 'Sign up')
            ->pipe(Pipeline::validateAll([
                'name' => Pipeline::for(NewUser::class)->pipe(CheckName::class),
                'email' => Pipeline::for(NewUser::class)->pipe(CheckEmail::class),
                'password' => Pipeline::for(NewUser::class)->pipe(CheckPassword::class),
                'confirmPassword' => Pipeline::for(NewUser::class)->pipe(CheckConfirmation::class),
                'terms' => Pipeline::for(NewUser::class)->pipe(CheckTerms::class),
            ], into: ValidSignUp::class))
            ->pipe(NewAccount::class)
            ->pipe(SaveAccount::class)
            ->pipeError(NoteConflict::class);
    }
}
