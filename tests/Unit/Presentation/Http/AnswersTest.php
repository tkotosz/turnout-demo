<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Application\SignUp\Error\Problem;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Presentation\Http\Answer\Conflict;
use Turnout\Demo\Presentation\Http\Answer\NoSuchUser;
use Turnout\Demo\Presentation\Http\CompareUsers\Compared;
use Turnout\Demo\Presentation\Http\DeleteUser\Deleted;
use Turnout\Demo\Presentation\Http\GetUser\Found;
use Turnout\Demo\Presentation\Http\ImportUsers\Imported;
use Turnout\Demo\Presentation\Http\ImportUsers\ReportInvalidRows;
use Turnout\Demo\Presentation\Http\ListUsers\Listed;
use Turnout\Demo\Presentation\Http\SignUp\Created;
use Turnout\Demo\Presentation\Http\SignUp\ReportInvalid;
use Turnout\Pipeline\Invalid;

/** The HTTP presentation's answers, each on its own: what a use case gave, as a response. */
final class AnswersTest extends TestCase
{
    public function testWhatTheUseCasesGive(): void
    {
        $ada = new User('ada', 'ada@example.com');
        $grace = new User('grace', 'grace@example.com');

        self::assertSame([201, '{"name":"grace","email":"grace@example.com"}'], self::read(new Created()($grace)));
        self::assertSame([201, '{"imported":2}'], self::read(new Imported()([$ada, $grace])));
        self::assertSame([200, '{"name":"ada","email":"ada@example.com"}'], self::read(new Found()($ada)));
        self::assertSame([200, '{"first":"ada","second":"grace","sameDomain":true}'], self::read(new Compared()(new Comparison($ada, $grace, true))));
        self::assertSame([204, ''], self::read(new Deleted()($ada)));
    }

    public function testTheListingAsJsonOrCsv(): void
    {
        $users = [new User('ada lovelace', 'ada@example.com')];
        $json = new Listed()(['type' => 'application/json', 'users' => $users]);
        $csv = new Listed()(['type' => 'text/csv', 'users' => $users]);

        self::assertSame(['application/json', 'Accept', '{"users":[{"name":"ada lovelace","url":"/users/ada%20lovelace"}]}'], [$json->getHeaderLine('Content-Type'), $json->getHeaderLine('Vary'), (string) $json->getBody()]);
        self::assertSame(['text/csv; charset=utf-8', "name,url\nada lovelace,/users/ada%20lovelace\n"], [$csv->getHeaderLine('Content-Type'), (string) $csv->getBody()]);
    }

    public function testTheErrorsTheyGive(): void
    {
        self::assertSame([422, '{"title":"Invalid sign-up","status":422,"errors":{"name":"at least 2 characters"}}'], self::read(new ReportInvalid()(new Invalid(['name' => new Problem('at least 2 characters')]))));
        self::assertSame([422, '{"title":"Invalid rows","status":422,"errors":[{"row":3,"field":"email","problem":"an email address, with an @"}]}'], self::read(new ReportInvalidRows()(new Invalid([2 => new InvalidField('email', 'an email address, with an @')]))));
        self::assertSame([409, '{"title":"Email taken","status":409,"detail":"ada@example.com is taken."}'], self::read(new Conflict()(new UserAlreadyExists('ada@example.com'))));
        self::assertSame([404, '{"title":"No such user","status":404,"detail":"There is no user named bob."}'], self::read(new NoSuchUser()(new UserNotFound('bob'))));
    }

    /** @return array{int, string} */
    private static function read(ResponseInterface $response): array
    {
        return [$response->getStatusCode(), (string) $response->getBody()];
    }
}
