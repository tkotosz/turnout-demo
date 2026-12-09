<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignUp\Data;

use Tkotosz\NoThrow\NoThrow;

/** A sign-up as sent, not checked yet: every field text, one not sent empty. */
final readonly class SignUpForm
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
