<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Turnout\Pipeline\NoThrow;

/** A sign-up as sent, not checked yet: a field not sent is empty. */
final readonly class SignUp
{
    #[NoThrow]
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public string $confirm,
        public string $terms,
    ) {
    }
}
