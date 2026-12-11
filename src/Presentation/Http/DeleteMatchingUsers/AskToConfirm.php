<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Http\Respond;

/**
 * Not confirmed: 428 Precondition Required, naming the users that match and giving a token for
 * them. The client sends the same request again with `"confirm": <the token>`; a set that changed
 * in between is asked about again.
 */
final readonly class AskToConfirm
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    public function __invoke(DeletionNotConfirmed $e): ResponseInterface
    {
        return $this->respond->problem(
            428,
            'Confirm the deletion',
            sprintf(
                '%s: send the request again with "confirm" set to the token given.',
                count($e->names) === 1 ? '1 user matches' : count($e->names) . ' users match',
            ),
            extensions: ['users' => $e->names, 'confirm' => ConfirmationToken::of($e->names)],
        );
    }
}
