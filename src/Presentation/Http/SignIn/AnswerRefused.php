<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\SignIn;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Http\Auth\Unauthenticated;

/** A wrong name or password: not authenticated, answered by the application (401, no challenge: it is a form). */
final readonly class AnswerRefused
{
    #[NoThrow]
    public function __invoke(WrongCredentials $e): Unauthenticated
    {
        return new Unauthenticated('The name or the password is wrong.', challenge: '');
    }
}
