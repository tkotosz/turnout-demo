<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Http\Respond;

/**
 * Not confirmed: 428 Precondition Required, naming the users that match. The client sends the same
 * request again with `"confirm": [those names]`; a set that changed in between is asked again.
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
                '%s: send the request again with "confirm" set to %s.',
                count($e->names) === 1 ? '1 user matches' : count($e->names) . ' users match',
                count($e->names) === 1 ? 'its name' : 'their names',
            ),
            extensions: ['confirm' => $e->names],
        );
    }
}
