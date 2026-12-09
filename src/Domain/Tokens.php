<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

/** The API tokens given out: which user each is of. */
interface Tokens
{
    /** The name of the user the token is of; null for a token not given out. */
    public function user(string $token): ?string;
}
