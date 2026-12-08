# Turnout demo

See `README.md` for what it is and how to run and test it.

- It shows Turnout as an application uses it: code people copy from. Keep it plain, each step a
  small class, and check it with PHPStan at level max.
- Keep it shaped as a project the skeleton starts: `public/index.php` as the skeleton has it,
  `config/services.php` defining only what the container can't build, routes as classes making
  their pipelines (their flow returned by `__invoke()`, steps named by class, made by the
  container) named by hand in `src/Api.php`. A dependency goes in the constructor of the step that
  uses it, never passed along by a route.
- Keep one routing: the framework's routes in `src/Api.php`, each route reading what it needs from
  `Matched` into typed values. The domain (`src/Users/`) knows nothing of HTTP.
- The viewer's end-to-end run is started on the documents `php write.php <folder>` writes (the
  pipeline and a few runs), and draws the `example-*` pictures from them. A change here
  that changes what the viewer shows needs the viewer's fixture re-exported (see the viewer's
  README) and those pictures redrawn (`npm run e2e -- --docs` in the viewer).
