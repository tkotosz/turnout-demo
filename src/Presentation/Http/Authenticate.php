<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http;

use Turnout\Demo\Domain\Tokens;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;
use Turnout\Http\Auth\Authenticated;
use Turnout\Http\Auth\Credentials;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Auth\Sessions;
use Turnout\Http\Auth\Unauthenticated;
use Turnout\Http\Routing\Matched;

/**
 * The user making the request: by an API token (`Authorization: Bearer …`), or by the session a
 * browser signed in to (its cookie). The routes that change something go through it. The route's
 * parameters go on as their types (PHPStan keeps them as it infers a template: `non-empty-string`
 * becomes `string`).
 */
final readonly class Authenticate
{
    public function __construct(
        private Users $users,
        private Tokens $tokens,
        private Sessions $sessions,
        private SessionCookie $cookie,
    ) {
    }

    /**
     * @template TParams of array<string, string|int>
     * @param Matched<TParams> $matched
     * @return Authenticated<User, TParams>|Unauthenticated
     */
    public function __invoke(Matched $matched): Authenticated|Unauthenticated
    {
        $token = Credentials::bearer($matched->request);
        $session = $this->cookie->read($matched->request);
        [$name, $why] = match (true) {
            $token !== null => [$this->tokens->user($token), 'The token is not valid.'],
            $session !== null => [$this->sessions->find($session)?->user, 'The session has ended: sign in again.'],
            default => [null, 'Sign in, or send a bearer token.'],
        };
        $user = $name === null ? null : $this->users->find($name);

        return $user instanceof User ? Authenticated::as($user, $matched) : new Unauthenticated($why);
    }
}
