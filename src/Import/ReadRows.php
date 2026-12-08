<?php

declare(strict_types=1);

namespace Turnout\Demo\Import;

use Turnout\Demo\Body;
use Turnout\Demo\Unreadable;
use Turnout\Http\Routing\Matched;

/** The body of `POST /users/import` read into its rows: `{"rows": [{"name": …, "email": …}, …]}`. */
final class ReadRows
{
    /**
     * @param Matched<array{}> $matched
     * @return list<Row>|Unreadable
     */
    public function __invoke(Matched $matched): array|Unreadable
    {
        $fields = Body::fields($matched->request);
        if ($fields instanceof Unreadable) {
            return $fields;
        }
        $records = $fields['rows'] ?? null;
        if (!is_array($records) || !array_is_list($records)) {
            return new Unreadable('rows is a list of records');
        }
        $rows = [];
        foreach ($records as $record) {
            $name = is_array($record) ? ($record['name'] ?? '') : null;
            $email = is_array($record) ? ($record['email'] ?? '') : null;
            if (!is_string($name) || !is_string($email)) {
                return new Unreadable('every row is a record with a name and an email, as text');
            }
            $rows[] = new Row($name, $email);
        }

        return $rows;
    }
}
