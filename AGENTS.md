# Turnout demo

See `README.md` for what it is and how to run and test it.

- It shows Turnout as an application uses it: code people copy from. Keep it plain, each step a
  small class, and check it with PHPStan at level max.
- Keep it shaped as a project the skeleton starts: `public/index.php` as the skeleton has it,
  `config/services.php` defining only what autowiring can't handle, endpoints and use cases as
  classes making their pipelines (their flow returned by `__invoke()`, steps named by class, made
  by the container), the endpoints named by hand in `src/Presentation/Http/Api.php`. A dependency goes in the
  constructor of the step that uses it, never passed along a pipeline.
- Keep the layout: `src/Domain/`, `src/Application/<UseCase>/` (the use case's pipeline, with
  `Component/`, `Data/`, `Error/`; what two share in `src/Application/Shared/`),
  `src/Infrastructure/` (adapters of the domain's interfaces), and `src/Presentation/Http/`
  (`Api.php`, `SignedIn.php`, `Answer/`, and `<UseCase>/` with its endpoint and the endpoint's
  own steps). Another way in (a console) would go beside it in `src/Presentation/`.
- `Domain/` and `Application/` never use HTTP: no PSR-7 message, nothing from `Turnout\Http`. A
  use case takes a command and gives a domain result or domain errors; its endpoint reads the
  request into the command (`MapRequest`), runs it (`->pipe(UseCase::class)`) and answers. An
  endpoint with no application logic (signing out) has no use case.
- Test at four levels: each component on its own (`tests/Unit/`), each use case on commands with
  stubs (`tests/Application/`), each endpoint on requests with stubs (`tests/Presentation/Http/`), and end to
  end through the kernel (`tests/EndToEnd/`).
- A field holding a secret is named so the trace recorder masks it (`password`,
  `confirmPassword`, `token`, …: see the library's tracing docs).
- The viewer's end-to-end run is started on the documents `php write.php <folder>` writes (the
  pipeline and a few runs), and draws the `example-*` pictures from them. A change here
  that changes what the viewer shows needs the viewer's fixture re-exported (see the viewer's
  README) and those pictures redrawn (`npm run e2e -- --docs` in the viewer).
