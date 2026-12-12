<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteMatchingUsers\Component;

use Generator;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\Matches;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Domain\Users;
use Turnout\Pipeline\Ask;
use Turnout\Pipeline\Effects;
use Turnout\Pipeline\Progress;

/**
 * Asks to confirm the deletion of exactly the users found; then deletes them one by one, reporting
 * how far it is. Not confirmed (no, or nobody answered): nothing deleted. The store can be down:
 * that throws.
 */
final readonly class DeleteMatches
{
    public function __construct(private Users $users)
    {
    }

    /** @return Generator<int, ConfirmDeletion|Progress, mixed, DeletedUsers|DeletionNotConfirmed> */
    #[Effects]
    public function __invoke(Matches $matches): Generator
    {
        $names = $matches->names();
        $confirmed = yield from Ask::for(new ConfirmDeletion($names, $matches->ids()));
        if ($confirmed !== true) {
            return new DeletionNotConfirmed($names, $matches->ids());
        }
        foreach ($matches->users as $i => $user) {
            $this->users->remove($user->id);
            yield new Progress($i + 1, count($matches->users), 'Deleting users');
        }

        return new DeletedUsers($names);
    }
}
