<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Http\Routing\Matched;

/** Requests for the tests: a GET, a form posted, JSON sent, a request a route took. */
final class Requests
{
    public static function get(string $path): ServerRequestInterface
    {
        return new Psr17Factory()->createServerRequest('GET', $path);
    }

    /** @param array<string, string> $fields */
    public static function form(string $path, array $fields, string $method = 'POST'): ServerRequestInterface
    {
        return new Psr17Factory()->createServerRequest($method, $path)
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withParsedBody($fields);
    }

    public static function json(string $path, mixed $data, string $method = 'POST'): ServerRequestInterface
    {
        $factory = new Psr17Factory();

        return $factory->createServerRequest($method, $path)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($factory->createStream(json_encode($data, JSON_THROW_ON_ERROR)));
    }

    public static function to(string $method, string $path): ServerRequestInterface
    {
        return new Psr17Factory()->createServerRequest($method, $path);
    }

    /**
     * @template TParams of array<string, string|int>
     * @param TParams $params
     * @return Matched<TParams>
     */
    public static function matched(ServerRequestInterface $request, array $params = []): Matched
    {
        return new Matched($request, $request->getMethod() . ' ' . $request->getUri()->getPath(), $params);
    }
}
