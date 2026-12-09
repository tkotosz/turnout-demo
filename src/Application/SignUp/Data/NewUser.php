<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Data;

use Tkotosz\NoThrow\NoThrow;

/** A sign-up as given, not checked yet: every field a string, one not given empty. */
final readonly class NewUser
{
    #[NoThrow]
    public function __construct(
        public string $name = '',
        public string $email = '',
        public string $password = '',
        public string $confirmPassword = '',
        public string $terms = '',
    ) {
    }
}
