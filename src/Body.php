<?php

declare(strict_types=1);

namespace Turnout\Demo;

use Psr\Http\Message\ServerRequestInterface;

/** A request's body as fields: a JSON object, or a form posted. */
final class Body
{
    /** @return array<array-key, mixed>|Unreadable */
    public static function fields(ServerRequestInterface $request): array|Unreadable
    {
        if (!str_starts_with($request->getHeaderLine('Content-Type'), 'application/json')) {
            $form = $request->getParsedBody();

            return is_array($form) ? $form : [];
        }
        $fields = json_decode((string) $request->getBody(), true);

        return is_array($fields) && ($fields === [] || !array_is_list($fields)) ? $fields : new Unreadable('the body is not a JSON object');
    }
}
