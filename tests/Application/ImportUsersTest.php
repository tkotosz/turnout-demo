<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Application\ImportUsers\ImportUsers;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Tests\Stubs;
use Turnout\Pipeline\Invalid;

/** Importing users, the use case resolved with stubs and given rows. */
final class ImportUsersTest extends TestCase
{
    public function testEveryRowIsMadeAUserAndKept(): void
    {
        $container = Stubs::container();

        $imported = Stubs::resolve(new ImportUsers()(), $container)(new Import([
            new Row('grace', 'grace@example.com'),
            new Row('linus', 'linus@example.com'),
        ]));

        self::assertEquals([new User('grace', 'grace@example.com'), new User('linus', 'linus@example.com')], $imported);
        self::assertCount(4, $container->get(Users::class)->all());
    }

    public function testEveryInvalidRowAtOnceByPosition(): void
    {
        $container = Stubs::container();

        $invalid = Stubs::resolve(new ImportUsers()(), $container)(new Import([
            new Row('x'),
            new Row('grace', 'grace@example.com'),
            new Row('linus', 'nope'),
        ]));

        self::assertEquals(new Invalid([
            0 => new InvalidField('name', 'at least 2 characters'),
            2 => new InvalidField('email', 'an email address, with an @'),
        ]), $invalid);
        self::assertCount(2, $container->get(Users::class)->all(), 'none kept');
    }

    public function testTheFirstEmailTakenStopsIt(): void
    {
        $container = Stubs::container();

        $taken = Stubs::resolve(new ImportUsers()(), $container)(new Import([
            new Row('grace', 'grace@example.com'),
            new Row('ada2', 'ada@example.com'),
            new Row('linus', 'linus@example.com'),
        ]));

        self::assertEquals(new UserAlreadyExists('ada@example.com'), $taken);
        self::assertSame(
            ['ada', 'alan', 'grace'],
            array_column($container->get(Users::class)->all(), 'name'),
            'the rows before it kept',
        );
    }
}
