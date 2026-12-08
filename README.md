# Turnout demo

A small users API built with Turnout: the web framework (`turnout/turnout`) on the typed
two-track pipelines (`turnout/pipeline`), values on one track and domain errors on the other,
checked by PHPStan. It is a project as the skeleton (`turnout/skeleton`) starts one, grown to
five routes.

## Reading it

Start where a request comes in, `public/index.php`, the skeleton's, never edited:

```php
Kernel::boot(dirname(__DIR__))->serve();
```

The kernel reads `config/services.php`. It tells the container three things:
- the application's class (`Application::class => Api::class`);
- how to build the users store (ada and alan, kept in memory);
- where the runs are kept (`Traces`).

The container builds everything else from its constructor: the application, and every route,
step and handler its pipeline names by class. `serve()` then:
1. reads the request PHP received (the PSR-7 implementation installed, `nyholm/psr7`, is found
   by `php-http/discovery`);
2. has the application answer it;
3. sends the response.

Then `src/Api.php`, the whole application: its five routes named by class (the first that takes
the request answers it), then the errors they can give, answered once. Each route is a class
making its pipeline, and `__invoke()` reads top to bottom: the route; what it needs read from the
request into typed values; the domain's steps; the response. Its steps are named by class
(`->pipe(SaveUser::class)`): a step needing the users store takes it in its own constructor, and
the container makes it, so no route or application passes anything along. One step is given as an
object, `new FindCompared($this->users, 'first')`, as it is made with which user to find.

| Route | Its pipeline | What it shows |
|---|---|---|
| `POST /users` | `SignUp/CreateUser` | the body read into a `SignUp`; every field checked at once (`validateAll`); a conflict answered by a pipeline of its own (`Conflict/AnswerConflict`: `tee` to a log that can be down, then a 409) |
| `POST /users/import` | `Import/ImportUsers` | rows read from JSON; every row checked at once (`validateEach`); each saved (`each`), the first conflict stopping it |
| `GET /users` | `Lookup/ListUsers` | each user described (`each`); the listing audited on the way (`tee`) |
| `GET /users/{name}` | `Lookup/GetUser` | a typed route parameter; not found answered after the routes |
| `GET /compare/{first}/{second}` | `Lookup/CompareUsers` | both users found (`all`), the first not found stopping it |

After the routes, as problem details (RFC 9457):
- the application's own answers (`src/Answers/`): no such user 404, a body that can't be read 400;
- the framework's: no route 404 (`NoSuchRoute`), and anything that broke (the store down) 500
  (`ServerError`).

- `src/Users/`: the domain, no HTTP: `User`, `Users` (the store; it can be down), the errors,
  `SaveUser`, `Log`.
- Every step is a small class taking one value and giving the next, or a domain error; the
  steps that answer make their responses with `Respond`.

## On the web

```sh
vendor/bin/turnout serve                                    # http://127.0.0.1:8000
curl http://127.0.0.1:8000/users/ada                        # {"name":"ada","email":"ada@example.com"}
curl -d name=grace -d email=grace@example.com -d password='correct horse' \
     -d confirm='correct horse' -d terms=yes http://127.0.0.1:8000/users    # 201, grace
```

The users are kept in memory: every request starts again from ada and alan.

Every request's run is kept in `var/traces` (or the folder `TURNOUT_TRACES` names), labeled with
its route, with the pipeline's document beside them. `vendor/bin/turnout view` (on
http://127.0.0.1:8070) draws the application and replays the runs. The viewer's own project,
started on the folder, does the same: `npm start -- ../demo/var/traces` in the viewer.

## Running it

Until the packages are published, it takes them from the folders beside it (composer path
repositories): `pipeline`, `turnout`, `types`, `phpstan-extension`, `phpstan-utility-types`,
`phpstan-no-throw`, `schemas`.

```sh
composer install
vendor/bin/phpunit                         # every request answered as it should be (the project booted), on a real server too
vendor/bin/phpstan analyse                 # level max, with Turnout's PHPStan extension

php write.php                              # a few requests' runs, kept in var/traces, for the viewer
```

## License

MIT, see `LICENSE`.
