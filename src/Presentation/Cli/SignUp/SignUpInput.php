<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\SignUp;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `users:sign-up <name> <email> --password … --terms`, as an object. */
final readonly class SignUpInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('The new user\'s name')] public string $name,
        #[Argument('Their email address')] public string $email,
        #[Option('Their password', shortcut: 'p')] public string $password = '',
        #[Option('They accept the terms')] public bool $terms = false,
    ) {
    }
}
