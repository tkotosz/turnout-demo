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

`src/Web/Web.php` is the application on the web, with Turnout's HTTP edge (`turnout/turnout`): a
PSR-7 request read into the application's own `Request` (a form or a JSON body), the application's
pipeline run, its `Response` written as a PSR-7 one. A body it cannot read is answered 400,
anything that breaks 500. `public/index.php` is the front controller:

```sh
php -S 127.0.0.1:8080 -t public
curl http://127.0.0.1:8080/users/ada                       # ada <ada@example.com>
curl -d name=grace -d email=grace@example.com -d password='correct horse' \
     -d confirm='correct horse' -d terms=yes http://127.0.0.1:8080/users    # created grace
```

The users are kept in memory: every request starts again from ada and alan.

## Running it

Until the packages are published, it takes them from the folders beside it (composer path
repositories): `pipeline`, `turnout`, `types`, `phpstan-extension`, `phpstan-utility-types`,
`phpstan-no-throw`.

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
