<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Turnout\Demo\Domain\User;

/**
 * Who is signed in, in a scenario: the user the sign-in use case gave for `Given ada has signed
 * in` (UsersContext), for the steps that act as them (DeleteUserContext). Asked for by type, new
 * for each scenario, as LastResult is.
 */
final class SignedIn
{
    /** the user signed in; null while nobody is */
    public ?User $user = null;
}
