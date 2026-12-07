<?php

declare(strict_types=1);

namespace Turnout\Demo\Web;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Users\Response;
use Turnout\Http\Respond;

/** The application's own response written as a PSR-7 one: its status, its text. */
final readonly class WriteResponse
{
    public function __construct(private Respond $respond)
    {
    }

    public function __invoke(Response $response): ResponseInterface
    {
        return $this->respond->text($response->status, $response->body);
    }
}
