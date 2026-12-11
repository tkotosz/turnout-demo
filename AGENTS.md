# Turnout demo

See `README.md` for what it is and how to run and test it.

- It shows Turnout as an application uses it: code people copy from. Keep it plain, each step a
  small class, and check it with PHPStan at level max (with PHPStan's deprecation rules, PHPUnit
  extension and strict rules, `?:` allowed) and PHP_CodeSniffer with PSR-12
  (`phpcs.xml.dist`, style rules only; `vendor/bin/phpcbf` fixes, long lines are wrapped by hand).
- Keep it shaped as a project the skeleton starts: `public/index.php` as the skeleton has it,
  `config/services.php` defining only what autowiring can't handle, endpoints and use cases as
  classes making their pipelines (their flow returned by `__invoke()`, steps named by class, made
  by the container), the endpoints named by hand in `src/Presentation/Http/Api.php`, the console
  commands in `src/Presentation/Cli/Cli.php`. A dependency goes in the
  constructor of the step that uses it, never passed along a pipeline.
- Keep the layout: `src/Domain/`, `src/Application/<UseCase>/` (the use case's pipeline, with
  `Component/`, `Data/`, `Error/`; what two share in `src/Application/Shared/`),
  `src/Infrastructure/` (adapters of the domain's interfaces), and `src/Presentation/Http/`
  (`Api.php`, `SignedIn.php`, `Answer/`, and `<UseCase>/` with its endpoint and the endpoint's
  own steps), and `src/Presentation/Cli/` (`Cli.php`, `Answer/`, and `<UseCase>/` with its
  command, its input class and the command's own steps).
- `Domain/` and `Application/` never use a way in: no PSR-7 message, nothing from `Turnout\Http`,
  `Turnout\Console` or Symfony Console; and `Presentation/Http` and `Presentation/Cli` never use
  each other. Dependencies point inward, as allowlists: `Domain/` uses only itself, the pipeline
  library and `#[NoThrow]`; `Application/` adds the domain; `Infrastructure/` only the domain and
  PDO; any other package or PHP class is listed there first, on purpose. All checked by PHPStan
  (`tests/Architecture/Layers.php`, phpat rules). A use case takes a command and gives a domain
  result or domain errors; its endpoint reads the request into the command (`MapRequest`), runs it
  (`->pipe(UseCase::class)`) and answers; its console command does the same from its input object,
  ending with an `Outcome`. An endpoint with no application logic (signing out) has no use case.
- What the API does for people is described first as scenarios in `features/` (Gherkin, run by
  Behat; `behat.php`): in the people's terms, never HTTP's or the console's, so each runs in the
  `application`, `http` and (tagged `@cli`) `cli` suites. Each context in `tests/Acceptance/`
  defines every step it runs itself, with no shared base class; checks with `webmozart/assert`
  (PHPUnit's assertions fail outside its runner). A case a feature covers is not tested again in
  `tests/Application/`.
- Test at four levels: each component on its own (`tests/Unit/`), each use case on commands with
  stubs (`tests/Application/`), each endpoint on requests and each console command on input
  objects with stubs (`tests/Presentation/Http/`, `tests/Presentation/Cli/`), and end to end
  through the kernel (`tests/EndToEnd/`).
- A field holding a secret is named so the trace recorder masks it (`password`,
  `confirmPassword`, `token`, …: see the library's tracing docs).
- The viewer's end-to-end run is started on the documents `php write.php <folder>` writes (the
  pipeline and a few runs), and draws the `example-*` pictures from them. A change here
  that changes what the viewer shows needs the viewer's fixture re-exported (see the viewer's
  README) and those pictures redrawn (`npm run e2e -- --docs` in the viewer).
