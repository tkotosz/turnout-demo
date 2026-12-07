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

## Running it

Until the packages are published, it takes them from the folders beside it (composer path
repositories): `pipeline`, `types`, `phpstan-extension`, `phpstan-utility-types`,
`phpstan-no-throw`.

```sh
composer install
vendor/bin/phpunit                         # every request answered as it should be
vendor/bin/phpstan analyse                 # level max, with Turnout's PHPStan extension

php write.php                              # its pipeline and a few runs, as documents in var/turnout
```

`write.php` writes the pipeline's document (`var/turnout/pipelines/`) and a trace of each request
it runs (`var/turnout/traces/`), with the library's `PipelineExport` and `Recorder`. Start the
Turnout viewer on that folder to see the flow and replay the runs (see the viewer's README).

## License

MIT, see `LICENSE`.
