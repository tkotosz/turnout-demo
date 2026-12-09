<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\Database;

use Turnout\Console\NoInput;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;

/** The sample users, ada and alan, with their passwords (made up: the demo's own). Run again, the same. */
final readonly class AddSampleUsers
{
    private const array SAMPLE = [
        'ada' => ['ada@example.com', 'analytical engine'],
        'alan' => ['alan@example.org', 'universal machine'],
    ];

    public function __construct(private Users $users, private Passwords $passwords)
    {
    }

    /** @return list<string> the users added */
    public function __invoke(NoInput $input): array
    {
        foreach (self::SAMPLE as $name => [$email, $password]) {
            $this->users->add(new User($name, $email));
            $this->passwords->keep($name, $password);
        }

        return array_keys(self::SAMPLE);
    }
}
