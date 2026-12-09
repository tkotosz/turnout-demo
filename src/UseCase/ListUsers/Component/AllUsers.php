<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\ListUsers\Component;

use Turnout\Demo\Domain\Users;
use Turnout\Demo\UseCase\ListUsers\Data\Listing;
use Turnout\Http\Negotiation\Negotiated;
use Turnout\Http\Routing\Matched;

/** Every user, in the media type chosen. */
final readonly class AllUsers
{
    public function __construct(private Users $users)
    {
    }

    /** @param Negotiated<Matched<array{}>> $request */
    public function __invoke(Negotiated $request): Listing
    {
        return new Listing($this->users->all(), $request->type);
    }
}
