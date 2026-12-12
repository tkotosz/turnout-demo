<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Presentation\Http\DeleteUser\AnswerNotYours;
use Turnout\Demo\Presentation\Http\DeleteUser\ToDeleteAccount;
use Turnout\Demo\Presentation\Http\ListUsers\ReadMediaType;
use Turnout\Demo\Presentation\Http\ListUsers\ToPageOfUsers;
use Turnout\Demo\Presentation\Http\SignIn\AnswerRefused;
use Turnout\Demo\Tests\TestUser;
use Turnout\Http\Auth\Authenticated;
use Turnout\Http\Auth\NotAllowed;
use Turnout\Http\Auth\Unauthenticated;
use Turnout\Http\Input\InvalidInput;
use Turnout\Http\Negotiation\Negotiated;
use Turnout\Http\Routing\Matched;
use Turnout\Testing\Requests;

/** The HTTP presentation's steps between a request and a use case, each on its own. */
final class StepsTest extends TestCase
{
    public function testARequestMadeACommand(): void
    {
        $ada = TestUser::of('ada', 'ada@example.com');
        $request = Authenticated::as(
            $ada,
            new Matched(Requests::to('DELETE', '/users/alan'), 'DELETE /users/{name}', ['name' => 'alan']),
        );
        $negotiated = new Negotiated(new Matched(Requests::get('/users'), 'GET /users', []), 'text/csv');

        self::assertEquals(new DeleteAccount($ada, 'alan'), new ToDeleteAccount()($request));
        self::assertEquals(new PageOfUsers(), new ToPageOfUsers()($negotiated));
        $csvPage = static fn (string $page): Negotiated => new Negotiated(
            new Matched(Requests::get('/users')->withQueryParams(['page' => $page]), 'GET /users', []),
            'text/csv',
        );
        self::assertEquals(new PageOfUsers(3), new ToPageOfUsers()($csvPage('3')));
        self::assertEquals(
            new InvalidInput(['page' => 'a page number: 1 or more']),
            new ToPageOfUsers()($csvPage('0')),
        );
        self::assertSame('text/csv', new ReadMediaType()($negotiated));
    }

    public function testTheApplicationsErrorsAsTheFrameworksOwn(): void
    {
        self::assertEquals(
            new NotAllowed('You can delete your own account only.'),
            new AnswerNotYours()(new NotYourAccount('alan')),
        );
        self::assertEquals(
            new Unauthenticated('The name or the password is wrong.', challenge: ''),
            new AnswerRefused()(new WrongCredentials()),
        );
    }
}
