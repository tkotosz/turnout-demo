# Turnout demo

See `README.md` for what it is and how to run and test it.

- It shows Turnout as an application uses it: code people copy from. Keep it plain, each step a
  small class, and check it with PHPStan at level max.
- Keep it shaped as a project the skeleton starts: `public/index.php` as the skeleton has it,
  `config/services.php` defining only what the container can't build, use cases as classes making
  their pipelines (their flow returned by `__invoke()`, steps named by class, made by the
  container) named by hand in `src/Http/Api.php`. A dependency goes in the constructor of the step
  that uses it, never passed along by a use case.
- Keep the layout: `src/Domain/` (no HTTP), `src/Infrastructure/` (adapters of the domain's
  interfaces), `src/Http/`, and `src/UseCase/<UseCase>/` with `Component/`, `Data/`, `Error/`.
  What two use cases share goes in `src/UseCase/Shared/`.
- Test at three levels: each component on its own (`tests/Unit/`), each use case's pipeline
  resolved with stubs (`tests/UseCase/`), and end to end through the kernel (`tests/EndToEnd/`).
- A field holding a secret is named so the trace recorder masks it (`password`,
  `confirmPassword`, `token`, …: see the library's tracing docs).
- The viewer's end-to-end run is started on the documents `php write.php <folder>` writes (the
  pipeline and a few runs), and draws the `example-*` pictures from them. A change here
  that changes what the viewer shows needs the viewer's fixture re-exported (see the viewer's
  README) and those pictures redrawn (`npm run e2e -- --docs` in the viewer).
