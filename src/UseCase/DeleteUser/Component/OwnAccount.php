<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\DeleteUser\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\User;
use Turnout\Http\Auth\Authenticated;
use Turnout\Http\Auth\NotAllowed;

/** A user deletes their own account only. */
final readonly class OwnAccount
{
    /**
     * @param Authenticated<User, array{name: string}> $request
     * @return Authenticated<User, array{name: string}>|NotAllowed
     */
    #[NoThrow]
    public function __invoke(Authenticated $request): Authenticated|NotAllowed
    {
        return $request->user->name === $request->params['name'] ? $request : new NotAllowed('You can delete your own account only.');
    }
}
