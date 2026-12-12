<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\Database;

use LogicException;
use Turnout\Console\NoInput;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserId;
use Turnout\Demo\Domain\UserName;
use Turnout\Demo\Domain\Users;

/**
 * The sample users, ada and alan, with their passwords (made up: the demo's own). Run again, the
 * same. Their ids are known, not random, so the configuration can give alan an API token.
 */
final readonly class AddSampleUsers
{
    public const string ADA = '4ba06277-23a7-4c8d-9c93-50ef5572784e';
    public const string ALAN = '3548e970-162d-4a62-b74c-d1f39a1c92bc';

    private const array SAMPLE = [
        'ada' => [self::ADA, 'ada@example.com', 'analytical engine'],
        'alan' => [self::ALAN, 'alan@example.org', 'universal machine'],
    ];

    public function __construct(private Users $users, private Passwords $passwords)
    {
    }

    /** @return list<string> the users added */
    public function __invoke(NoInput $input): array
    {
        foreach (self::SAMPLE as $name => [$id, $email, $password]) {
            $kept = $this->users->add(self::user($id, $name, $email));
            if ($kept instanceof User) {
                $this->passwords->keep($kept->id, $password);
            }
        }

        return array_keys(self::SAMPLE);
    }

    /** @throws LogicException a sample user is not valid: a mistake in SAMPLE */
    private static function user(string $id, string $name, string $email): User
    {
        $userId = UserId::from($id);
        $userName = UserName::from($name);
        $address = EmailAddress::from($email);
        if ($userId instanceof InvalidValue || $userName instanceof InvalidValue || $address instanceof InvalidValue) {
            throw new LogicException("The sample user \"$name\" is not valid.");
        }

        return new User($userId, $userName, $address);
    }
}
