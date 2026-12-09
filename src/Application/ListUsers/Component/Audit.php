<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\User;

/** Notes how many users were listed: a dead end on the value track, the users go on unchanged. */
final class Audit
{
    /** @var list<string> */
    public array $notes = [];

    /** @param list<User> $users */
    #[NoThrow]
    public function __invoke(array $users): void
    {
        $this->notes[] = count($users) . ' users listed';
    }
}
