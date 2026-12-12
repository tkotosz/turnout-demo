<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\SignUp;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Demo\Domain\User;

/** The user made, said. */
final readonly class SaySignedUp
{
    #[NoThrow]
    public function __invoke(User $user): Outcome
    {
        return Outcome::success("Signed up {$user->name->asString()} <{$user->email->asString()}>.");
    }
}
