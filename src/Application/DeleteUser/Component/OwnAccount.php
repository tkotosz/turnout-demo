<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteUser\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;

/** A user deletes their own account only. */
final readonly class OwnAccount
{
    #[NoThrow]
    public function __invoke(DeleteAccount $request): DeleteAccount|NotYourAccount
    {
        return $request->by->name->asString() === $request->name ? $request : new NotYourAccount($request->name);
    }
}
