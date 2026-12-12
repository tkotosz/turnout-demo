<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\UserName;

/**
 * A sign-up whose every field passed its check: what the checks gave, by field (`validateAll`'s
 * `into`). Not the NewUser again: the name and email address are value objects here, and the terms
 * a yes or no, not the text a form sent.
 */
final readonly class ValidSignUp
{
    #[NoThrow]
    public function __construct(
        public UserName $name,
        public EmailAddress $email,
        public string $password,
        public string $confirmPassword,
        public bool $terms,
    ) {
    }
}
