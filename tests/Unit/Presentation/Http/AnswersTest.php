<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfile;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Presentation\Http\Answer\AnswerConflict;
use Turnout\Demo\Presentation\Http\Answer\AnswerNoSuchUser;
use Turnout\Demo\Presentation\Http\CompareUsers\RespondWithComparison;
use Turnout\Demo\Presentation\Http\DeleteUser\RespondDeleted;
use Turnout\Demo\Presentation\Http\GetUser\RespondWithUser;
use Turnout\Demo\Presentation\Http\ImportUsers\ReportInvalidRows;
use Turnout\Demo\Presentation\Http\ImportUsers\RespondImported;
use Turnout\Demo\Presentation\Http\ListUsers\RespondWithUsers;
use Turnout\Demo\Presentation\Http\SignUp\ReportInvalid;
use Turnout\Demo\Presentation\Http\SignUp\RespondCreated;
use Turnout\Demo\Tests\TestUser;
use Turnout\Http\Respond;
use Turnout\Pipeline\Invalid;

final class AnswersTest extends TestCase
{
    public function testWhatTheUseCasesGive(): void
    {
        $ada = TestUser::of('ada', 'ada@example.com');
        $grace = TestUser::of('grace', 'grace@example.com');

        self::assertSame(
            [201, '{"name":"grace","email":"grace@example.com"}'],
            self::read(new RespondCreated(new Respond())($grace)),
        );
        self::assertSame([201, '{"imported":2}'], self::read(new RespondImported(new Respond())([$ada, $grace])));
        self::assertSame(
            [200, '{"name":"ada","email":"ada@example.com"}'],
            self::read(new RespondWithUser(new Respond())(new UserProfile('ada', 'ada@example.com'))),
        );
        self::assertSame(
            [200, '{"first":"ada","second":"grace","sameDomain":true}'],
            self::read(new RespondWithComparison(new Respond())(new Comparison('ada', 'grace', true))),
        );
        self::assertSame([204, ''], self::read(new RespondDeleted(new Respond())($ada)));
    }

    public function testTheListingAsJsonOrCsv(): void
    {
        $users = new Listing([new ListedUser('ada lovelace', 'ada@example.com')], 1, 1);
        $json = new RespondWithUsers(new Respond())(['type' => 'application/json', 'users' => $users]);
        $csv = new RespondWithUsers(new Respond())(['type' => 'text/csv', 'users' => $users]);

        self::assertSame([
            'application/json',
            'Accept',
            '',
            '{"users":[{"name":"ada lovelace","url":"/users/ada%20lovelace"}],"page":1,"pages":1}',
        ], [
            $json->getHeaderLine('Content-Type'),
            $json->getHeaderLine('Vary'),
            $json->getHeaderLine('Link'),
            (string) $json->getBody(),
        ]);
        self::assertSame(
            ['text/csv; charset=utf-8', "name,url\nada lovelace,/users/ada%20lovelace\n"],
            [$csv->getHeaderLine('Content-Type'), (string) $csv->getBody()],
        );
    }

    public function testAPageLinksToTheNextAndThePrevious(): void
    {
        $middle = new Listing([new ListedUser('ada', 'ada@example.com')], 2, 3);

        self::assertSame(
            '</users>; rel="prev", </users?page=3>; rel="next"',
            new RespondWithUsers(new Respond())(['type' => 'application/json', 'users' => $middle])
                ->getHeaderLine('Link'),
        );
        self::assertSame(
            '</users?page=2>; rel="prev"',
            new RespondWithUsers(new Respond())(['type' => 'text/csv', 'users' => new Listing([], 3, 3)])
                ->getHeaderLine('Link'),
            'in CSV too',
        );
    }

    public function testTheErrorsTheyGive(): void
    {
        self::assertSame(
            [422, '{"title":"Invalid sign-up","status":422,"errors":{"name":"at least 2 characters"}}'],
            self::read(
                new ReportInvalid(new Respond())(new Invalid(['name' => new InvalidValue('at least 2 characters')])),
            ),
        );
        $invalidRow = new Invalid([2 => new InvalidField('email', 'an email address, with an @')]);
        self::assertSame([
            422,
            '{"title":"Invalid rows","status":422,'
            . '"errors":[{"row":3,"field":"email","problem":"an email address, with an @"}]}',
        ], self::read(new ReportInvalidRows(new Respond())($invalidRow)));
        self::assertSame(
            [409, '{"title":"Email taken","status":409,"detail":"ada@example.com is taken."}'],
            self::read(new AnswerConflict(new Respond())(UserAlreadyExists::email('ada@example.com'))),
        );
        self::assertSame(
            [409, '{"title":"Name taken","status":409,"detail":"ada is taken."}'],
            self::read(new AnswerConflict(new Respond())(UserAlreadyExists::name('ada'))),
        );
        self::assertSame(
            [404, '{"title":"No such user","status":404,"detail":"There is no user named bob."}'],
            self::read(new AnswerNoSuchUser(new Respond())(new UserNotFound('bob'))),
        );
    }

    /** @return array{int, string} */
    private static function read(ResponseInterface $response): array
    {
        return [$response->getStatusCode(), (string) $response->getBody()];
    }
}
