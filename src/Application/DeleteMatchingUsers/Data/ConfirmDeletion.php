<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteMatchingUsers\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\Effect;

/**
 * The question asked before deleting: "delete these users?", yes or no. It names the users found, so
 * the answer is about exactly them.
 *
 * @implements Effect<bool>
 */
final readonly class ConfirmDeletion implements Effect
{
    /** @param non-empty-list<string> $names */
    #[NoThrow]
    public function __construct(public array $names)
    {
    }
}
