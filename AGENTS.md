# Turnout demo

See `README.md` for what it is and how to run and test it.

- It shows Turnout as an application uses it: code people copy from. Keep it plain, each step a
  small class, and check it with PHPStan at level max.
- The viewer's end-to-end run serves this application (`vendor/bin/turnout view`) and records its
  runs (`php record.php`), and draws the library's `example-*` docs pictures from it. A change here
  that changes what the viewer shows needs the viewer's fixture re-exported (see the viewer's
  README) and those pictures redrawn (`npm run e2e -- --docs` in the viewer).
