<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\Database;

use LogicException;
use Turnout\Console\NoInput;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserName;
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
            $this->users->add(self::user($name, $email));
            $this->passwords->keep($name, $password);
        }

        return array_keys(self::SAMPLE);
    }

    /** @throws LogicException a sample user is not valid: a mistake in SAMPLE */
    private static function user(string $name, string $email): User
    {
        $userName = UserName::from($name);
        $address = EmailAddress::from($email);
        if ($userName instanceof InvalidValue || $address instanceof InvalidValue) {
            throw new LogicException("The sample user \"$name\" is not valid.");
        }

        return new User($userName, $address);
    }
}
