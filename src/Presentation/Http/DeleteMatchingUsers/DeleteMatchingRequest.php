<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Tkotosz\NoThrow\NoThrow;

/**
 * The request's body: the start of the names to delete, and, once a 428 has shown the users that
 * match, the token it gave for them (`confirm`).
 */
final readonly class DeleteMatchingRequest
{
    /** @param non-empty-string $prefix */
    #[NoThrow]
    public function __construct(public string $prefix, public ?string $confirm = null)
    {
    }
}
