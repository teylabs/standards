# Tey Standards

Before implementing a page, action, MCP tool, setting, notification, job or integration, call bakery.find (offline: `php artisan standards:pattern "<intent or path>"`). Follow the feature plan or leaf it returns, scaffold with its `standards:make` command and use @if (\Tey\Standards\Adoption\Bakery::built(base_path())) the app's own Bakery components (this app is built from the Bakery, not tey/kit) @else its kit components @endif . Stamp hand-written new files `standards-pattern: <leaf-id>`, or `gap` when no leaf fits.

`php artisan standards:check --changed` must pass before every commit and push. Fix findings; add an allowlist entry only for reviewed debt, never one generated from current violations.

Run `php artisan standards:preflight` before deploy migrations and stop on a nonzero exit. A skipped check is not a pass.
