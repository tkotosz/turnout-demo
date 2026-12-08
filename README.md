# Turnout demo

A small users application built with Turnout's pipelines (`turnout/pipeline`): typed two-track pipelines, values on
one track and domain errors on the other, checked by PHPStan.

- **Routes** chosen by `Pipeline::choose()`: create a user, import users, list them, get one,
  compare two.
- **A sign-up** checked with `Pipeline::validateAll()`: every field's problem reported at once.
- **An import** of rows checked with `Pipeline::validateEach()`, then saved with
  `Pipeline::each()`.
- **A comparison** of two users found with `Pipeline::all()`.
- **Errors handled** on the error track: a conflict answered by a pipeline of its own (logged, and
  answered all the same when the log is down), a missing user, a store that is down.

`src/Users/App.php` builds the whole flow; every step, check and handler is a small class beside
it.

## On the web

`src/Web/Web.php` is the application's HTTP API, written with Turnout's web framework
(`turnout/turnout`): the requests it takes, each by its route (`GET /users/{name}`, …), read into
the application's own `Request` (a form or a JSON body), the application's pipeline run (with its
own routing: `write.php` drives it without HTTP), its `Response` written as a PSR-7 one. A request
the API does not take is answered 404, a body it cannot read 400, both as problem details
(RFC 9457); anything that breaks 500. `public/index.php` is the front controller:

```sh
php -S 127.0.0.1:8080 -t public
curl http://127.0.0.1:8080/users/ada                       # ada <ada@example.com>
curl -d name=grace -d email=grace@example.com -d password='correct horse' \
     -d confirm='correct horse' -d terms=yes http://127.0.0.1:8080/users    # created grace
```

The users are kept in memory: every request starts again from ada and alan.

Every request's run is kept in `var/traces` (or the folder `TURNOUT_TRACES` names), labeled with
its route, with the `Web` pipeline's document beside them. The viewer started on the folder
replays them: `npm start -- ../demo/var/traces` in the viewer.

## Running it

Until the packages are published, it takes them from the folders beside it (composer path
repositories): `pipeline`, `turnout`, `types`, `phpstan-extension`, `phpstan-utility-types`,
`phpstan-no-throw`, `schemas`.

```sh
composer install
vendor/bin/phpunit                         # every request answered as it should be, on the web too
vendor/bin/phpstan analyse                 # level max, with Turnout's PHPStan extension

php write.php                              # its pipeline and a few runs, as documents in var/turnout
```

`write.php` writes the pipelines' documents (the application's and the web edge's, in
`var/turnout/pipelines/`) and a trace of each request
it runs (`var/turnout/traces/`), with the library's `PipelineExport` and `Recorder`. Start the
Turnout viewer on that folder to see the flow and replay the runs (see the viewer's README).

## License

MIT, see `LICENSE`.
