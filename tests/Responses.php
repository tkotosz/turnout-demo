<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use PHPUnit\Framework\Assert;
use Psr\Http\Message\ResponseInterface;

/** What an endpoint answered, for tests: checked to be a response (not an error left to the application). */
final class Responses
{
    private function __construct()
    {
    }

    /** The status of the response an endpoint answered with. */
    public static function status(mixed $answer): int
    {
        Assert::assertInstanceOf(ResponseInterface::class, $answer, 'the endpoint answered itself');

        return $answer->getStatusCode();
    }
}
