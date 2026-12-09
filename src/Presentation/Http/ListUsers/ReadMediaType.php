<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\ListUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Http\Negotiation\Negotiated;

/** The media type the request accepts, of those the listing comes in. */
final readonly class ReadMediaType
{
    /** @param Negotiated<mixed> $request */
    #[NoThrow]
    public function __invoke(Negotiated $request): string
    {
        return $request->type;
    }
}
