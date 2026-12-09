# Turnout demo

A small users API built with Turnout: the web framework (`turnout/turnout`) on the typed
two-track pipelines (`turnout/pipeline`), values on one track and domain errors on the other,
checked by PHPStan. It is a project as the skeleton (`turnout/skeleton`) starts one, grown to
eight use cases: sign-up, import, listing, lookups, sign-in and out, and a protected delete.

## Reading it

Start where a request comes in, `public/index.php`, the skeleton's, never edited:

```php
Kernel::boot(dirname(__DIR__))->serve();
```

The kernel reads `config/services.php`. It tells the container what it can't build from a
constructor alone:
- the application's class (`Application::class => Api::class`);
- the domain's interfaces and their adapters (users, passwords, API tokens, the log);
- sessions (kept as files, so they last from one request to the next) and their cookie;
- where the runs are kept (`Traces`).

The container builds everything else: the application, and every use case, step and handler its
pipeline names by class.

### The layout

```
src/
  Domain/           User, the ports (Users, Passwords, Tokens, Log) and the errors they give; no HTTP
  Infrastructure/   the adapters: in memory, each able to be "down" to show what a failure does
  Http/             Api (the whole application), SignedIn (who makes a request), shared answers
  UseCase/<UseCase>/
    <UseCase>.php   makes its pipeline: the route, then its steps, top to bottom
    Component/      its steps and handlers, each a small class
    Data/           its values: what a request is read into, what goes between steps
    Error/          its domain errors
  UseCase/Shared/   what two use cases share (saving a user, answering a conflict)
```

`src/Http/Api.php` is the whole application: a cross-site request that would change something is
refused (`SameOrigin`), then its use cases (the first whose route takes the request answers it),
then the errors they can give, each answered once: the application's own (no such user, 404) and
the framework's (input 400/422, authentication 401, authorization 403, negotiation 406, no route
404, anything broken 500).

| Use case | Route | What it shows |
|---|---|---|
| `SignUp` | `POST /users` | the request (a form or JSON) read into `SignUpForm` (`MapRequest`); every field checked at once (`validateAll`); a conflict answered by a pipeline of its own (`tee` to a log that can be down, then a 409) |
| `ImportUsers` | `POST /users/import` | signed in (`SignedIn`); rows read from JSON; every row checked at once (`validateEach`); each saved (`each`), the first conflict stopping it |
| `ListUsers` | `GET /users` | JSON or CSV by `Accept` (`Negotiate`, 406 otherwise); the listing audited on the way (`tee`) |
| `GetUser` | `GET /users/{name}` | a typed route parameter; not found answered after the routes |
| `CompareUsers` | `GET /compare/{first}/{second}` | both users found (`all`), the first not found stopping it |
| `DeleteUser` | `DELETE /users/{name}` | signed in, then authorization: one's own account only (`NotAllowed`, 403) |
| `SignIn` | `POST /session` | a name and password checked; a session started, its id in a cookie |
| `SignOut` | `DELETE /session` | signed in; the session ended, its cookie cleared |

`SignedIn` takes an API token (`Authorization: Bearer …`) or a session's cookie, and gives on
`Authenticated<User, …>`: the request, its route parameters and the user.

Every step is a small class taking one value and giving the next, or a domain error. A step
needing a store takes it in its own constructor, and the container makes it, so no use case
passes anything along.

## Tests

Three levels, each with the in-memory adapters standing in for real ones:
- `tests/Unit/`: each component on its own, made with `new` and called: no pipeline, no kernel.
- `tests/UseCase/`: each use case's pipeline resolved with a small container of stubs
  (`Stubs`) and run on requests: what it answers itself, and what it leaves to the application.
- `tests/EndToEnd/`: the project booted as its front controller boots it, on requests; the front
  controller on PHP's web server, a session lasting from one request to the next; `write.php`'s
  documents.

## On the web

```sh
vendor/bin/turnout serve                                    # http://127.0.0.1:8000
curl http://127.0.0.1:8000/users/ada                        # {"name":"ada","email":"ada@example.com"}
curl -H 'Accept: text/csv' http://127.0.0.1:8000/users      # name,url …
curl -c jar -d name=ada -d password='analytical engine' http://127.0.0.1:8000/session    # signed in
curl -b jar -X DELETE http://127.0.0.1:8000/users/alan      # 403: ada's own account only
curl -H 'Authorization: Bearer demo-token-alan' -H 'Content-Type: application/json' \
     -d '{"rows": [{"name": "grace", "email": "grace@example.com"}]}' http://127.0.0.1:8000/users/import
```

The users and passwords are kept in memory: every request starts again from ada (password
`analytical engine`) and alan (`universal machine`, token `demo-token-alan`). Sessions are kept in
`var/sessions` (or the folder `TURNOUT_SESSIONS` names).

Every request's run is kept in `var/traces` (or the folder `TURNOUT_TRACES` names), labeled with
its route, with the pipeline's document beside them; passwords, tokens and cookies are masked.
`vendor/bin/turnout view` (on http://127.0.0.1:8070) draws the application and replays the runs.
The viewer's own project, started on the folder, does the same: `npm start -- ../demo/var/traces`
in the viewer.

## Running it

Until the packages are published, it takes them from the folders beside it (composer path
repositories): `pipeline`, `turnout`, `types`, `phpstan-extension`, `phpstan-utility-types`,
`phpstan-no-throw`, `schemas`, `no-throw`, `container`.

```sh
composer install
vendor/bin/phpunit                         # components, use cases, end to end (on a real server too)
vendor/bin/phpstan analyse                 # level max, with Turnout's PHPStan extension

php write.php                              # a few requests' runs, kept in var/traces, for the viewer
```

## License

MIT, see `LICENSE`.
