<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;

/** The request made the use case's command (its confirmation answers the question, see ConfirmFromRequest). */
final readonly class ToDeleteMatching
{
    #[NoThrow]
    public function __invoke(DeleteMatchingRequest $request): DeleteMatching
    {
        return new DeleteMatching($request->prefix);
    }
}
