<?php

declare(strict_types=1);

namespace Turnout\Demo\Web;

use Turnout\Demo\Users\Request;
use Turnout\Http\Routing\Matched;

/**
 * A request a route of the API took, read into the application's own request: its method, its
 * path, and its body's fields (a form, or a JSON object), with `rows` (a list of records, for an
 * import) apart. The application then works with typed values, not with PSR-7's.
 */
final class ReadRequest
{
    /** @param Matched<array<string, string|int>> $matched */
    public function __invoke(Matched $matched): Request|Unreadable
    {
        $request = $matched->request;
        $fields = $request->getParsedBody();
        if (str_starts_with($request->getHeaderLine('Content-Type'), 'application/json')) {
            $fields = json_decode((string) $request->getBody(), true);
            if (!is_array($fields)) {
                return new Unreadable('the body is not a JSON object');
            }
        }
        $body = [];
        $rows = [];
        foreach (is_array($fields) ? $fields : [] as $name => $value) {
            if ($name === 'rows' && is_array($value) && array_is_list($value)) {
                foreach ($value as $row) {
                    if (!is_array($row) || !self::texts($row)) {
                        return new Unreadable('every row is a record of text fields');
                    }
                    /** @var array<string, string> $row checked above */
                    $rows[] = $row;
                }
            } elseif (is_string($value)) {
                $body[(string) $name] = $value;
            } else {
                return new Unreadable("the field $name is not text");
            }
        }

        return new Request($request->getMethod(), $request->getUri()->getPath(), $body, $rows);
    }

    /** @param array<mixed> $record */
    private static function texts(array $record): bool
    {
        foreach ($record as $name => $value) {
            if (!is_string($name) || !is_string($value)) {
                return false;
            }
        }

        return true;
    }
}
