<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\UseCase\ListUsers;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\UseCase\ListUsers\Component\AllUsers;
use Turnout\Demo\UseCase\ListUsers\Component\Audit;
use Turnout\Demo\UseCase\ListUsers\Component\Listed;
use Turnout\Demo\UseCase\ListUsers\Data\Listing;
use Turnout\Http\Negotiation\Negotiated;

/** The listing's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testEveryUserInTheTypeChosen(): void
    {
        $users = [new User('ada', 'ada@example.com')];

        $listing = new AllUsers(new InMemoryUsers($users))(new Negotiated(Requests::matched(Requests::get('/users')), 'text/csv'));

        self::assertEquals(new Listing($users, 'text/csv'), $listing);
    }

    public function testAListingIsAudited(): void
    {
        $audit = new Audit();

        $audit(new Listing([new User('ada', 'a@b'), new User('alan', 'c@d')], 'application/json'));

        self::assertSame(['2 users listed'], $audit->notes);
    }

    public function testListedAsJsonOrCsv(): void
    {
        $users = [new User('ada lovelace', 'ada@example.com')];

        $json = new Listed()(new Listing($users, 'application/json'));
        $csv = new Listed()(new Listing($users, 'text/csv'));

        self::assertSame(['application/json', 'Accept', '{"users":[{"name":"ada lovelace","url":"/users/ada%20lovelace"}]}'], [$json->getHeaderLine('Content-Type'), $json->getHeaderLine('Vary'), (string) $json->getBody()]);
        self::assertSame(['text/csv; charset=utf-8', "name,url\nada lovelace,/users/ada%20lovelace\n"], [$csv->getHeaderLine('Content-Type'), (string) $csv->getBody()]);
    }
}
