<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteUser;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Domain\User;
use Turnout\Http\Auth\Authenticated;

/**
 * The request made a command: the user signed in asks to delete the account the path names. (Its
 * parameter is a `string`, not a `non-empty-string`: PHPStan generalizes it through the generic
 * authenticating step.)
 */
final readonly class ToDeleteAccount
{
    /** @param Authenticated<User, array{name: string}> $request */
    #[NoThrow]
    public function __invoke(Authenticated $request): DeleteAccount
    {
        return new DeleteAccount($request->user, $request->params['name']);
    }
}
