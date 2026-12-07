# Turnout demo

See `README.md` for what it is and how to run and test it.

- It shows Turnout as an application uses it: code people copy from. Keep it plain, each step a
  small class, and check it with PHPStan at level max.
- The viewer's end-to-end run is started on the documents `php write.php <folder>` writes (the
  pipeline and a few runs), and draws the `example-*` pictures from them. A change here
  that changes what the viewer shows needs the viewer's fixture re-exported (see the viewer's
  README) and those pictures redrawn (`npm run e2e -- --docs` in the viewer).
