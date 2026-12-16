# Turnout demo

[![CI](https://github.com/tkotosz/turnout-demo/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/turnout-demo/actions/workflows/ci.yml)

A small users API built with Turnout: the web framework (`tkotosz/turnout`) on the typed
two-track pipelines (`tkotosz/turnout-pipeline`), values on one track and domain errors on the other,
checked by PHPStan. It is a project as the skeleton (`tkotosz/turnout-skeleton`) starts one, grown to
eight use cases behind nine endpoints: sign-up, import, listing, lookups, sign-in and out, a
protected delete, and a deletion of matching users that asks to confirm. Four of the use cases are
console commands too.

## Reading it

Start where a request comes in, `public/index.php`, the skeleton's, never edited:

```php
Kernel::boot(dirname(__DIR__))->serve();
```

The kernel reads `config/services.php`. It tells the container what it can't build from a
constructor alone:
- the application's class (`Application::class => Api::class`), and the console commands'
  (`Commands::class => Cli::class`);
- the database (SQLite, in the file `DATABASE_PATH` names: `.env` says `var/demo.sqlite`) and its
  migrations;
- the domain's interfaces and their adapters (users and passwords in the database, API tokens,
  the log);
- sessions (kept as files, so they last from one request to the next) and their cookie;
- where the runs are kept (`Traces`).

The container builds everything else: the application and the commands, and every endpoint, use
case, step and handler their pipelines name by class.

### The layout

```
src/
  Domain/           User and its values (UserId, UserName, EmailAddress: made valid or not at all),
                    the ports (Users, Passwords, Tokens, Log) and the errors they give
  Application/<UseCase>/
    <UseCase>.php   makes its pipeline: a command in, a domain result or domain errors out
    Component/      its steps and handlers, each a small class
    Data/           its values: the command it takes, what goes between steps
    Error/          its domain errors
    ReadModel/      a use case that only reads: the interface it reads through, and what that gives
                    (a ListedUser, a UserProfile: made for what it shows, not the entity)
  Application/Shared/  what two use cases share (saving a user, noting a conflict)
  Infrastructure/   the adapters, of the domain's ports and of the read models: in memory, each able
                    to be "down" to show what a failure does; Sqlite/ the database's (users,
                    passwords, the read models from the same tables), its connection and migrations
  Presentation/Http/   the way in over HTTP
    Api.php         the whole application over HTTP
    Authenticate.php  who makes a request
    Answer/         answers several endpoints use (404, 409)
    <UseCase>/      <UseCase>Endpoint.php and its own steps: the route, the request read into the
                    use case's command, the use case, its result and errors answered
  Presentation/Cli/    the way in from a console
    Cli.php         the console commands, listed
    Answer/         answers the commands share (an email address taken)
    <UseCase>/      <UseCase>Command.php, its input class and its own steps: the command line read
                    into the use case's command, the use case, its result and errors answered
migrations/         the database's tables, one SQL file each, run in order (db:migrate)
features/           the business rules, one feature per use case (Behat)
tests/              the five kinds of tests (see Tests)
tests/services.php  the test container: what differs from config/services.php (the in-memory adapters)
config/services.php how to build what the container can't: the adapters, the sessions, the runs kept
public/index.php    the front controller: boots the project, answers the request (not edited)
write.php           a few runs kept, and the pipeline's document, for the viewer and its tests
.env                where it runs (APP_ENV=dev), the database's file; .env.local for a machine's own
```

The four layers of a layered (domain-driven) design: the domain, the application's use cases, the
infrastructure the domain's ports are implemented with, and the presentation, the ways in: HTTP,
and a console, calling the same use cases.

The application knows no HTTP: nothing in `Domain/` or `Application/` takes a request or gives a
response, so a use case runs (and is tested) on a plain command, and runs from a console command
as it does from an endpoint (a queue worker could be next). An endpoint wraps a use case for HTTP:

```php
Pipeline::for(ServerRequestInterface::class, 'Sign up endpoint')
    ->pipe(Route::post('/users'))
    ->pipe(MapRequest::to(NewUser::class))     // the request read into the command
    ->pipe(SignUp::class)                      // the use case: a pipeline of its own
    ->pipe(RespondCreated::class)              // 201
    ->pipeError(ReportInvalid::class)          // 422, by field
    ->pipeError(AnswerConflict::class)         // 409
    ->pipeError(UnprocessableInput::class)     // 422: input of the wrong type
    ->pipeError(BadRequest::class);            // 400: a body it cannot read
```

An endpoint answers every error its steps give, so its pipeline reads from the request to every
response it can give. Only two things leave it: `NotAccepted` (the request is for another
route, and the Api tries the next endpoint) and `BrokenPipe` (an exception, answered once with
500). Its type says so: `Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe>`,
and PHPStan reports an endpoint that leaves anything else.

Steps are named for what they do (`RespondCreated`, `AnswerConflict`, `ToNewUser`), values and
errors for what they are (`NewUser`, `UserAlreadyExists`): a board in the viewer reads as a
sentence.

The use cases' own errors that an HTTP status means are answered by the endpoint, or turned into
the framework's (`NotYourAccount` into `NotAllowed`, `WrongCredentials` into `Unauthenticated`);
an endpoint with nothing for the application to do (signing out: a cookie and a session) has no
use case.

`src/Presentation/Http/Api.php` is the whole application: a cross-site request that would change something is
refused (`SameOrigin`, 403), then its endpoints (`Choose the endpoint`: the first whose route
takes the request answers it), then what is left: a request no route takes (404), and anything
broken (500).

| Endpoint | Route | Use case | What it shows |
|---|---|---|---|
| `SignUpEndpoint` | `POST /users` | `SignUp` | the request (a form or JSON) read into `NewUser` (`MapRequest`); every field checked at once (`validateAll`), the name and email address made value objects, the checked fields a `ValidSignUp` (`into`); a conflict noted by a pipeline of its own (`tee` to a log that can be down) |
| `ImportUsersEndpoint` | `POST /users/import` | `ImportUsers` | signed in (`Authenticate`); rows read from JSON; every row checked at once (`validateEach`); each saved (`each`), the first conflict stopping it |
| `ListUsersEndpoint` | `GET /users?page=2` | `ListUsers` | JSON or CSV by `Accept` (`Negotiate`, 406 otherwise), the type and a page of users side by side (`all`), `Link` to the next and the previous page; the listing audited on the way (`tee`) |
| `GetUserEndpoint` | `GET /users/{name}` | `GetUser` | the route's parameter read into `UserByName`; not found, 404; the answer cached (`ETag`: a client that has it gets 304) |
| `CompareUsersEndpoint` | `GET /compare/{first}/{second}` | `CompareUsers` | both users found (`all`), the first not found stopping it |
| `DeleteUserEndpoint` | `DELETE /users/{name}` | `DeleteUser` | signed in; authorization in the use case: one's own account only (`NotYourAccount`, 403) |
| `SignInEndpoint` | `POST /session` | `SignIn` | a name and password checked by the use case; a session started, its id in a cookie |
| `SignOutEndpoint` | `DELETE /session` | none | signed in; the session ended, its cookie cleared |
| `DeleteMatchingUsersEndpoint` | `POST /users/delete-matching` | `DeleteMatchingUsers` | signed in; the use case asks to confirm in the middle of its work, answered from the request (`Pipeline::answering()`, below): 428 with the users that match and a token, then deleted once the token comes back |

A console command wraps the same use case for the command line:

```php
Pipeline::for(SignUpInput::class, 'Sign up command')   // users:sign-up <name> <email> <password> --terms
    ->pipe(ToNewUser::class)                           // the command line read into the command
    ->pipe(SignUp::class)                              // the same use case
    ->pipe(SaySignedUp::class)                         // [OK] Signed up grace …
    ->pipeError(ReportProblems::class)                 // by field, exit code 2
    ->pipeError(AnswerTaken::class)               // exit code 1
    ->pipeError(SomethingBroke::class);                // exit code 1, saying where and what
```

| Command | Use case | What it shows |
|---|---|---|
| `users:sign-up <name> <email> <password> [--terms]` | `SignUp` | the input object read by the framework (`#[Argument]`, `#[Option]`; the password asked for, hidden, when not typed: `#[Ask]`), made the use case's `NewUser`; the same problems as the endpoint's, by field |
| `users:list` | `ListUsers` | no input (`NoInput`); the users as plain lines |
| `users:import <file>` | `ImportUsers` | a JSON file read into `Import` as the endpoint reads the body (`{"rows": [...]}`); a file it cannot read, the invalid rows |
| `db:migrate` | none | the database's tables made, the migrations not run yet run in order |
| `db:seed` | none | the sample users added: ada and alan |
| `users:delete-matching <prefix> [--yes]` | `DeleteMatchingUsers` | a step that asks in the middle of its work (`#[Effects]`): the users that match listed, then confirmed on the terminal (`AnswersQuestions`) or by the command's own `--yes` (its input class declares it); its progress drawn as a bar; without a terminal and `--yes`, nothing asked and nothing deleted (exit code 2) |

`DeleteMatchingUsers` asks its question as a value
(`yield from Ask::for(new ConfirmDeletion($names, $ids))`) and knows nothing of who answers. Over
HTTP the answer comes with the request: the first `POST /users/delete-matching` gets 428 with the
users that match and a token for them; the same request sending the token back (`"confirm": "…"`)
deletes them. The token is of the users' ids, not their names: users deleted and made again under
the same names are asked about again. The endpoint reads `confirm` with the rest of its input and
runs the use case in `Pipeline::answering(ConfirmFromRequest::class,
DeleteWhatTheRequestConfirms::class)`: the answers made from the request (yes only for the token of
exactly the users found), for the part of the endpoint that makes the use case's command and runs
it.

The one typing a command runs the application: no one signs in, and something broken is told
with what broke.

`Authenticate` takes an API token (`Authorization: Bearer …`) or a session's cookie, and gives on
`Authenticated<User, …>`: the request, its route parameters and the user.

Every step is a small class taking one value and giving the next, or a domain error. A step
needing a store takes it in its own constructor, and the container makes it, so no pipeline
passes anything along.

## Tests

Five kinds, each proving one thing (as the app skeleton has them, and Turnout's docs, "Testing an
application", explain):

| Kind | Proves | Where | Run with |
|---|---|---|---|
| Application | the use cases do what the people using the API want | `features/`, `tests/Application/` | `vendor/bin/behat` |
| Unit | a component does its job, every edge of it | `tests/Unit/` | `vendor/bin/phpunit` |
| Port | a way in turns its input into a use case's command, and results and errors into answers | `tests/Ports/Http/`, `tests/Ports/Cli/` | `vendor/bin/phpunit` |
| Contract | the in-memory adapters behave as the SQLite ones | `tests/Contract/` | `vendor/bin/phpunit` |
| End to end | the booted project, its real container, configuration and database, holds together | `tests/EndToEnd/` | `vendor/bin/phpunit` |

- **The features**, one per use case (`sign_up.feature`, `list_users.feature`, …), say what the
  API does in the people's words, each opening with its rules. Behat runs them in one suite
  through the use cases, on the application's own container with the in-memory adapters
  (`tests/TestContainer.php`, made anew for each scenario, from `config/services.php` with
  `tests/services.php` laid over it: only what differs). Each use case has its context
  (`SignUpContext`: its `When`, running it named by class, `$this->pipelines->run(SignUp::class,
  $newUser)`, and the `Then`s about its answer). The steps several features use are in
  `UsersContext`: the accounts, set up through the adapters and checked through the use cases.
  What crosses contexts is in small objects Behat gives every context of a scenario alike:
  `LastResult` (what the last use case gave) and `SignedIn` (who is signed in). `behat.php` lists
  every context.
- **The port tests** run each endpoint on requests and each console command on input objects,
  with a stand-in in place of its use case (`Turnout\Testing\StandIn`, through
  `Pipelines::with()`): the command the input became (`$standIn->received()`), and each answer,
  reached by what the stand-in gives. No sample users and no rules run again; an endpoint behind
  `Authenticate` gets ada and her token (`AdaToken`). The application as a whole (`ApiTest`,
  through the kernel) has what no endpoint answers alone: the cross-site check, a path or a method
  no route takes, and a store that is down. Requests are built and responses read with the
  framework's `Turnout\Testing\Requests` and `Responses`.
- **The contract tests** give the same cases to the in-memory and the SQLite `Users` and
  `Passwords`: the application and port tests run on the in-memory ones, so they must behave
  alike (they found the in-memory users listed in another order).
- **End to end**, a few on purpose: a request through the booted project and its database, a
  304 from the kernel's edge, the console commands where a terminal is needed (a password asked
  for, a deletion confirmed), the database commands, the front controller on PHP's web server (a
  session lasting from one request to the next), and `write.php`'s documents. On SQLite in memory
  (`TestDatabase`), each test in a transaction rolled back after it.

### Example runs

The application tests run every use case on chosen inputs and a known state. Kept, their runs are
examples: one for each example of a rule, replayed in the viewer on the board of the use case they
ran, labeled with the scenario's title (`Sign up › A new user signs up`; a scenario outline's row
adds its values: `(name: "bob", password: "analytical engine")`). They are kept on demand only,
never in a plain test run (CI included):

```sh
TURNOUT_EXAMPLES=1 vendor/bin/behat     # the example runs kept in var/examples/
vendor/bin/turnout runs --examples      # listed, one line each
vendor/bin/turnout view                 # replayed on the boards, apart from the requests' runs
```

`TURNOUT_EXAMPLES` set to anything else than `1` names the folder to keep them in, relative to the
project unless absolute (`vendor/bin/turnout runs --traces <folder>` lists them). The test
container's `Traces` keeps them (`tests/services.php`): every run, with its values (test data;
passwords and tokens masked). A scenario whose steps run several use cases gives a run of each,
under the same label (`A new user signs up`: signing up, then the `Then`s getting the user and
signing in). `ExampleContext`, a shared
context with no steps, empties the folder before the suite, so it holds the examples of the last
run only, and writes each scenario's title in `CurrentExample`, which the `Traces` reads as the
runs' label.

`tests/Architecture/ConventionsTest.php` checks the conventions above, as PHPUnit tests: every use
case has its feature and its context, every context is listed in `behat.php`, every endpoint is
named in `Api` and every command in `Cli`, and each has its port test (the database commands run
no use case: they are listed there as exceptions, tested end to end). A failure names the file to
add or the line to write.

`tests/Architecture/Layers.php` keeps the layers apart: the domain, the application and the adapters
may use only what is listed for them (dependencies point inward; any other package, or a PHP class
like `PDO`, has to be added to the list), the domain and the application use no HTTP and no console,
and neither way in uses the other. These are architecture rules
([phpat](https://github.com/carlosas/phpat)), checked by PHPStan: every dependency it sees counts,
whether imported, written out in full or named in PHPDoc.

PHP's functions that fail by returning `false` are called as their `Safe\` versions
([thecodingmachine/safe](https://github.com/thecodingmachine/safe)), which throw; PHPStan reports
one that isn't. An adapter turns Safe's exceptions into what it promises (`Database::open()`: a
`PDOException`; `Migrations`: a `RuntimeException` naming the file), and a step turns them into
its domain error (`ReadFile`: `UnreadableFile`). Where `false` is an answer rather than a failure,
PHP's own function stays, the reason said beside it (the end-to-end test waiting for its server).

## On the web

```sh
vendor/bin/turnout serve                                    # http://127.0.0.1:8000
curl http://127.0.0.1:8000/users/ada                        # {"name":"ada","email":"ada@example.com"}
curl -H 'Accept: text/csv' http://127.0.0.1:8000/users      # name,url …
curl -c jar -d name=ada -d password='analytical engine' http://127.0.0.1:8000/session    # signed in
curl -b jar -X DELETE http://127.0.0.1:8000/users/alan      # 403: ada's own account only
curl -H 'Authorization: Bearer demo-token-alan' -H 'Content-Type: application/json' \
     -d '{"rows": [{"name": "grace", "email": "grace@example.com"}]}' http://127.0.0.1:8000/users/import
curl -H 'Authorization: Bearer demo-token-alan' -H 'Content-Type: application/json' \
     -d '{"prefix": "a"}' http://127.0.0.1:8000/users/delete-matching       # 428: users ["ada", "alan"], confirm "a38edff9…"
curl -H 'Authorization: Bearer demo-token-alan' -H 'Content-Type: application/json' \
     -d '{"prefix": "a", "confirm": "a38edff91c87c01e5f2f0d88f35977491b81882e67529aa9c48b694ae4e81ba3"}' \
     http://127.0.0.1:8000/users/delete-matching                            # 200: deleted
```

`postman/turnout-demo.postman_collection.json` has every endpoint for Postman (File → Import),
each request testing the status it should answer with; its "Delete matching users" folder keeps
the token the first request gets and sends it back in the second. `npx newman run` on the file
runs the whole collection.

The users and passwords are kept in the database: `db:seed` adds ada (password
`analytical engine`) and alan (`universal machine`, token `demo-token-alan`). Sessions are kept in
`var/sessions` (or the folder `TURNOUT_SESSIONS` names). A listing comes a page at a time
(`GET /users?page=2`, 20 to a page, `Link` to the others), and a user answered twice is 304 the
second time when the client sends its `ETag` back (`If-None-Match`).

Every request's run is kept in `var/traces` (or the folder `TURNOUT_TRACES` names), labeled with
its route, with the pipeline's document beside them; passwords, tokens and cookies are masked.
`vendor/bin/turnout view` (on http://127.0.0.1:8070) draws the application and replays the runs.
The viewer alone, started on the folder, replays them too: `vendor/bin/turnout-viewer var/traces`.

### Spans

Every run is also given OpenTelemetry spans
([tkotosz/turnout-opentelemetry](https://github.com/tkotosz/turnout-opentelemetry)): one for the
run (`turnout Users API`, with `turnout.run_id`, the run's file), and one inside it for each stage
it went through (`SignUp`, `CheckPassword`, …: its kind, its file and line, its outcome, the class of
a domain error). In development they are written as JSON on the error output once the request or
the command ends: in the terminal running `vendor/bin/turnout serve`, or after a command's output.

```sh
vendor/bin/turnout users:list                    # the users, then the spans
vendor/bin/turnout users:list 2>/dev/null        # the users only
vendor/bin/turnout users:list 2>&1 >/dev/null | grep '"name"'   # the spans' names only
```

The OpenTelemetry SDK is a development package here (`open-telemetry/sdk`), set up in
`config/services.php` with its console exporter; installed without the development packages, the
demo makes no spans. The tests leave them out (`tests/services.php`, and the end-to-end tests'
kernels). An application sends them to its monitoring over OTLP instead, the provider made from
the `OTEL_*` variables (`.env` sets `OTEL_SERVICE_NAME`): see turnout-opentelemetry's
documentation, ["Setting it up"](https://turnout-opentelemetry.readthedocs.io/).

## On the command line

```sh
vendor/bin/turnout list                                     # the framework's tools and the users:* commands
vendor/bin/turnout db:migrate                               # the database's tables
vendor/bin/turnout db:seed                                  # ada and alan
vendor/bin/turnout users:list                               # ada <ada@example.com> …
vendor/bin/turnout users:sign-up grace grace@example.com --terms   # the password asked for, hidden
vendor/bin/turnout users:sign-up g nope ''                  # every problem, exit code 2
vendor/bin/turnout users:sign-up grace ada@example.com 'correct horse' --terms --steps   # the steps as they run
vendor/bin/turnout users:import rows.json                   # {"rows": [{"name": …, "email": …}]}
vendor/bin/turnout users:delete-matching a                  # ada and alan listed, then asked; a progress bar
vendor/bin/turnout users:delete-matching a -n               # nobody to answer: nothing deleted, exit code 2
vendor/bin/turnout users:delete-matching a --yes            # deleted without asking
```

The commands work on the same database as the requests: a user signed up on the command line is
there for the next request. Their runs are kept beside the
requests', and `vendor/bin/turnout view` draws each command's pipeline beside the application.

## Running it

```sh
composer create-project tkotosz/turnout-demo turnout-demo
```

It needs PHP's SQLite driver (`pdo_sqlite`: the `php-sqlite` package on Arch and Manjaro,
`php-sqlite3` on Debian and Ubuntu, then `extension=pdo_sqlite` in `php.ini` where the
distribution leaves it commented).

```sh
composer install                           # in a clone of the repository (create-project installs them)
vendor/bin/turnout db:migrate              # the database's tables, in var/demo.sqlite (DATABASE_PATH)
vendor/bin/turnout db:seed                 # the sample users: ada and alan
vendor/bin/phpunit                         # components, use cases, endpoints and commands, end to end (on a real server too)
vendor/bin/behat                           # the application tests: features/, one per use case
vendor/bin/phpstan analyse                 # level max, strict rules, Turnout's PHPStan extension, the layers
vendor/bin/phpcs                           # code style: PSR-12, classes imported with use (vendor/bin/phpcbf fixes what it can)

php write.php                              # a few requests' runs, kept in var/traces, for the viewer (on a database in memory)
TURNOUT_EXAMPLES=1 vendor/bin/behat        # the tests' runs kept as examples, in var/examples/ (see Example runs)
vendor/bin/turnout view                    # http://127.0.0.1:8070: the pipelines drawn, the runs and the examples replayed
```

Without `TURNOUT_EXAMPLES`, the tests keep no runs, and the viewer lists no examples.

`vendor/bin/turnout shell` (PsySH, `psy/psysh`, is required for development) opens a prompt on
the booted application, its services at hand: on its own container, `config/services.php` with
the database; with `--services tests/services.php`, on the test container's definitions laid over
it (the in-memory adapters). `run(SignUp::class, …)` runs a use case and sums its run up. The
viewer (`turnout view`) has "Try" to put a scenario together from the steps `features/` uses, run
it with Behat on the test container and replay its runs at once ("Try from here" on an example
run, "Copy as scenario" to paste it into a feature).

## License

MIT, see `LICENSE`.
