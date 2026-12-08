# Turnout demo

A small users API built with Turnout: the web framework (`turnout/turnout`) on the typed
two-track pipelines (`turnout/pipeline`), values on one track and domain errors on the other,
checked by PHPStan.

## Reading it

Start where a request comes in, `public/index.php`:

```php
$users = new Users([new User('ada', 'ada@example.com'), new User('alan', 'alan@example.org')]);
$traces = new Traces(getenv('TURNOUT_TRACES') ?: __DIR__ . '/../var/traces', Keep::Every, values: true);

Server::serve(Api::pipeline($users), traces: $traces);
```

`Server::serve()` reads the request PHP received, has the application answer it, and sends the
response; the PSR-7 implementation installed (`nyholm/psr7`) is found by `php-http/discovery`.

Then `src/Api.php`, the whole application: its five routes (the first that takes the request
answers it), then the errors they can give, answered once. Each route is a class with its
pipeline, read top to bottom: the route; what it needs read from the request into typed values;
the domain's steps; the response.

| Route | Its pipeline | What it shows |
|---|---|---|
| `POST /users` | `SignUp/CreateUser` | the body read into a `SignUp`; every field checked at once (`validateAll`); a conflict answered by a pipeline of its own (`Conflict/AnswerConflict`: `tee` to a log that can be down, then a 409) |
| `POST /users/import` | `Import/ImportUsers` | rows read from JSON; every row checked at once (`validateEach`); each saved (`each`), the first conflict stopping it |
| `GET /users` | `Lookup/ListUsers` | each user described (`each`); the listing audited on the way (`tee`) |
| `GET /users/{name}` | `Lookup/GetUser` | a typed route parameter; not found answered after the routes |
| `GET /compare/{first}/{second}` | `Lookup/CompareUsers` | both users found (`all`), the first not found stopping it |

After the routes (`src/Answers/`): no such user 404, a body that cannot be read 400, no route 404
(problem details, RFC 9457), and anything that broke (the store down) 500.

- `src/Users/`: the domain, no HTTP: `User`, `Users` (the store; it can be down), the errors,
  `SaveUser`, `Log`.
- Every step is a small class taking one value and giving the next, or a domain error; the
  steps that answer make their responses with `Respond`.

## On the web

```sh
php -S 127.0.0.1:8080 -t public
curl http://127.0.0.1:8080/users/ada                       # {"name":"ada","email":"ada@example.com"}
curl -d name=grace -d email=grace@example.com -d password='correct horse' \
     -d confirm='correct horse' -d terms=yes http://127.0.0.1:8080/users    # 201, grace
```

The users are kept in memory: every request starts again from ada and alan.

Every request's run is kept in `var/traces` (or the folder `TURNOUT_TRACES` names), labeled with
its route, with the pipeline's document beside them. The viewer started on the folder replays
them: `npm start -- ../demo/var/traces` in the viewer.

## Running it

Until the packages are published, it takes them from the folders beside it (composer path
repositories): `pipeline`, `turnout`, `types`, `phpstan-extension`, `phpstan-utility-types`,
`phpstan-no-throw`, `schemas`.

```sh
composer install
vendor/bin/phpunit                         # every request answered as it should be, on a real server too
vendor/bin/phpstan analyse                 # level max, with Turnout's PHPStan extension

php write.php                              # a few requests' runs, kept in var/traces, for the viewer
```

## License

MIT, see `LICENSE`.
