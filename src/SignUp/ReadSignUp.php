<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Turnout\Demo\Body;
use Turnout\Demo\Unreadable;
use Turnout\Http\Routing\Matched;

/** The body of `POST /users` (a form, or a JSON object) read into a SignUp: every field text. */
final class ReadSignUp
{
    /** @param Matched<array{}> $matched */
    public function __invoke(Matched $matched): SignUp|Unreadable
    {
        $fields = Body::fields($matched->request);
        if ($fields instanceof Unreadable) {
            return $fields;
        }
        $texts = [];
        foreach (['name', 'email', 'password', 'confirm', 'terms'] as $name) {
            $value = $fields[$name] ?? '';
            if (!is_string($value)) {
                return new Unreadable("the field $name is not text");
            }
            $texts[$name] = $value;
        }

        return new SignUp($texts['name'], $texts['email'], $texts['password'], $texts['confirm'], $texts['terms']);
    }
}
