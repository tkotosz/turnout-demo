<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Pipeline\Answer;

/**
 * The use case's question answered from the request: the deletion is confirmed when the request
 * sends the token of exactly the users found; not answered when it sends none.
 */
final readonly class ConfirmFromRequest
{
    /** @return list<Answer<*>> */
    #[NoThrow]
    public function __invoke(DeleteMatchingRequest $request): array
    {
        $confirm = $request->confirm;

        return [
            Answer::to(
                ConfirmDeletion::class,
                static fn (ConfirmDeletion $question): ?bool => $confirm === null
                    ? null
                    : hash_equals(ConfirmationToken::of($question->names), $confirm),
            ),
        ];
    }
}
