<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use Tkotosz\Container\Container;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\Tokens;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Auth\Sessions;
use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\Pipeline;

/**
 * The port tests' container: the application's own (TestContainer: config/services.php with the
 * in-memory adapters), the sample users in it: ada and alan kept, ada's password
 * `analytical engine` and token `t-ada`, sessions in memory; or the services given instead.
 */
final class Stubs
{
    /** @param array<string, object> $services */
    public static function container(array $services = []): Container
    {
        return TestContainer::create([
            Users::class => new InMemoryUsers([
                new User('ada', 'ada@example.com'),
                new User('alan', 'alan@example.org'),
            ]),
            Passwords::class => new InMemoryPasswords(['ada' => 'analytical engine']),
            Tokens::class => new FixedTokens(['t-ada' => 'ada']),
            Log::class => new InMemoryLog(),
            Sessions::class => new InMemorySessions(),
            SessionCookie::class => SessionCookie::named('session'),
            ...$services,
        ]);
    }

    /**
     * @template TIn
     * @template TOut
     * @template TErr of DomainError
     * @param Pipeline<TIn, TOut, TErr> $pipeline
     * @return Pipeline<TIn, TOut, TErr>
     */
    public static function resolve(Pipeline $pipeline, Container $container): Pipeline
    {
        return $pipeline->resolve($container->get(...));
    }
}
