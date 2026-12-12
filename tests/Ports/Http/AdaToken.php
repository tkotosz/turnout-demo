<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use Psr\Http\Message\ServerRequestInterface;
use Tkotosz\Container\Container;
use Turnout\Demo\Domain\Tokens;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;

/**
 * For an endpoint behind `Authenticate`: a container where `t-ada` is ada's API token, and ada a
 * user, so the authenticating step finds her. That is all the data such a port test needs: the
 * use case behind the endpoint is a stand-in.
 */
final class AdaToken
{
    public static function user(): User
    {
        return TestUser::of('ada', 'ada@example.com');
    }

    public static function container(): Container
    {
        return TestContainer::create([
            Users::class => new InMemoryUsers([self::user()]),
            Tokens::class => new FixedTokens(['t-ada' => TestUser::id('ada')->asString()]),
        ]);
    }

    public static function on(ServerRequestInterface $request): ServerRequestInterface
    {
        return $request->withHeader('Authorization', 'Bearer t-ada');
    }
}
