# Turnout demo

See `README.md` for what it is and how to run and test it.

- It shows Turnout as an application uses it: code people copy from. Keep it plain, each step a
  small class, and check it with PHPStan at level max (with PHPStan's deprecation rules, PHPUnit
  extension and strict rules, `?:` allowed) and PHP_CodeSniffer with PSR-12
  (`phpcs.xml.dist`, style rules only: classes imported with `use`, root-namespace ones too, never
  `\RuntimeException`; `vendor/bin/phpcbf` fixes, long lines are wrapped by hand).
- Keep it shaped as a project the skeleton starts: `public/index.php` as the skeleton has it,
  `config/services.php` defining only what autowiring can't handle, endpoints and use cases as
  classes making their pipelines (their flow returned by `__invoke()`, steps named by class, made
  by the container), the endpoints named by hand in `src/Presentation/Http/Api.php`, the console
  commands in `src/Presentation/Cli/Cli.php`. A dependency goes in the
  constructor of the step that uses it, never passed along a pipeline.
- Keep the layout: `src/Domain/`, `src/Application/<UseCase>/` (the use case's pipeline, with
  `Component/`, `Data/`, `Error/`, and `ReadModel/` for one that only reads: the interface it reads
  through and what that gives; what two share in `src/Application/Shared/`),
  `src/Infrastructure/` (adapters of the domain's interfaces and of the read models), and `src/Presentation/Http/`
  (`Api.php`, `SignedIn.php`, `Answer/`, and `<UseCase>/` with its endpoint and the endpoint's
  own steps), and `src/Presentation/Cli/` (`Cli.php`, `Answer/`, and `<UseCase>/` with its
  command, its input class and the command's own steps).
- `Domain/` and `Application/` never use a way in: no PSR-7 message, nothing from `Turnout\Http`,
  `Turnout\Console` or Symfony Console; and `Presentation/Http` and `Presentation/Cli` never use
  each other. Dependencies point inward, as allowlists: `Domain/` uses only itself, the pipeline
  library and `#[NoThrow]`; `Application/` adds the domain; `Infrastructure/` only the domain, the
  read models (`Application/*/ReadModel/`), PDO and Safe's exceptions; any other package or PHP class is listed there first, on purpose. PHP's
  functions that fail by returning `false` are called as their `Safe\` versions; an adapter catches
  Safe's exceptions and throws what it promises; where `false` is an answer, PHP's own function
  stays, the rule silenced on that line with the reason. All checked by PHPStan
  (`tests/Architecture/Layers.php`, phpat rules). A use case takes a command and gives a domain
  result or domain errors; its endpoint reads the request into the command (`MapRequest`), runs it
  (`->pipe(UseCase::class)`) and answers; its console command does the same from its input object,
  ending with an `Outcome`. An endpoint with no application logic (signing out) has no use case.
- Tests, five kinds (README "Tests"; Turnout's docs, "Testing an application"):
  - what the API does for people is a scenario in `features/` first (Behat, one `application`
    suite: the use cases on the application's container with the in-memory adapters,
    `tests/TestContainer.php` booting it with `tests/services.php`: only what differs from
    `config/services.php`; a new interface's in-memory adapter goes there), in the people's terms; one feature and one context per use case
    (`tests/Application/<UseCase>Context.php`), the steps several features use in `UsersContext`,
    what crosses contexts in `LastResult` and `SignedIn`, every context listed in `behat.php`, no
    base contexts; `ExampleContext` (hooks only) labels the example runs `TURNOUT_EXAMPLES=1
    vendor/bin/behat` keeps in `var/examples/` (README "Example runs"); contexts run use cases with `Pipelines` (`run(SignUp::class, ...)`), take
    services as typed parameters, check with `webmozart/assert`. A rule a feature covers is
    not tested again elsewhere; the edges of the component behind it are its unit test's;
  - each component on its own (`tests/Unit/`);
  - each endpoint and each console command (`tests/Ports/Http/`, `tests/Ports/Cli/`): the
    translation only, the use case a stand-in (`StandIn::giving(...)`,
    `Pipelines::with([UseCase::class => ...])`); `ApiTest` for what only the application as a
    whole answers, through the kernel (`TestContainer::kernel()`);
  - the in-memory `Users` and `Passwords` against the SQLite ones (`tests/Contract/`): the same
    cases;
  - end to end through the booted project (`tests/EndToEnd/`): a few, for what needs it.
  The conventions are tested too (`tests/Architecture/ConventionsTest.php`, PHPUnit): every use
  case has its feature and its context, every context is listed in `behat.php`, every endpoint is
  named in `Api` and every command in `Cli`, and each has its port test (the database commands,
  running no use case, are listed as exceptions there, with the reason); a failure names the file
  to add or the line to write.
- A field holding a secret is named so the trace recorder masks it (`password`,
  `confirmPassword`, `token`, …: see the library's tracing docs).
- The viewer's end-to-end run is started on the documents `php write.php <folder>` writes (the
  pipeline and a few runs), committed in the viewer (`npm run e2e:documents` there writes them
  again), and draws the `example-*` pictures from them. A change here that changes what the viewer
  shows needs those documents and the viewer's unit-test fixture written again (see the viewer's
  README) and those pictures redrawn (`npm run e2e -- --docs` in the viewer).

## Finding your way

Read the application's shape and its runs as text before opening files:

- `vendor/bin/turnout map`: every route and console command, one block each: its stages with
  their file and line, a use case's steps inline in brackets (shown once; by name where used
  again), the errors each stage gives, what answers them, and `⚡` on a stage that may throw.
  `turnout map <text>` shows only the routes and commands whose name, path or class holds the
  text (`turnout map SignUp`); `--no-files` leaves the files out.
- `vendor/bin/turnout runs`: the runs kept in `var/traces/` (`php write.php` keeps a few), newest
  first, one line each: when, the label, the outcome (a value, which error, or broken) and the
  stage that broke. `--failed` shows the failed runs only; `--examples` the example runs the
  tests kept in `var/examples/` (`TURNOUT_EXAMPLES=1 vendor/bin/behat` keeps them): how each use
  case carries each scenario through, labeled with the scenario's title.
- `vendor/bin/turnout run <id>`: one run, stage by stage, nested stages indented, each with its
  rail and its time, its values when the run kept them (long ones cut, `--full` for all), and
  where a stage threw, the exception with its file and line.
- `runs` and `run` take `--traces <folder>` for runs kept elsewhere (the folder `TURNOUT_TRACES`
  names, a server's, a CI run's).
- `vendor/bin/turnout view`: the same on boards, in the browser, for a person to look at; the
  example runs apart from the requests' and commands' runs.

## Pitfalls

Each with what to do instead. Add one when you find it; one fixed in Turnout leaves the list.

- PHPStan reads no `@param` PHPDoc on an arrow function, so a handler typed there loses what the
  PHPDoc said (`Invalid<InvalidValue>` read as `Invalid`). A handler taking `Invalid<X>`, or
  anything only PHPDoc can say, is a class with a typed `__invoke()` (`ReportInvalid`), or a named
  function.
- `Pipeline::validateAll()` gives each part's value with its type widened: a part giving a
  `non-empty-string` arrives as `string`. The step after it takes the wider type, and checks the
  value again where the narrower one matters (a value object's `from()`).
- PHPStan's result cache, kept from another PHP version, hides errors. After switching PHP
  versions, run `vendor/bin/phpstan clear-result-cache` before `vendor/bin/phpstan analyse`.
