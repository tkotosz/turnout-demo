<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\SignUp;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Ask;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/**
 * `users:sign-up <name> <email> [<password>] [--terms]`, as an object; the password asked for,
 * hidden, when it was not typed.
 */
final readonly class SignUpInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('The new user\'s name')] public string $name,
        #[Argument('Their email address')] public string $email,
        #[Argument('Their password')] #[Ask('Their password?', hidden: true)] public string $password,
        #[Option('They accept the terms')] public bool $terms = false,
    ) {
    }
}
