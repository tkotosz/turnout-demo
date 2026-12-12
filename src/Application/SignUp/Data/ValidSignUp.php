<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Data;

use Tkotosz\NoThrow\NoThrow;

/**
 * A sign-up whose every field passed its check: what the checks gave, by field (`validateAll`'s
 * `into`). Not the NewUser again: the terms are a yes or no here, not the text a form sent.
 */
final readonly class ValidSignUp
{
    #[NoThrow]
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public string $confirmPassword,
        public bool $terms,
    ) {
    }
}
